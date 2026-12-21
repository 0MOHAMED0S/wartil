@extends('dashboard.layouts.master')

@section('title')
    <span class="fw-bold text-dark">سجل التدقيق والنشاط</span>
@endsection

@section('styles')
    <style>
        :root {
            --audit-primary: #1a4d2e;
            --audit-teal: #0d9488;
            --audit-emerald: #2d8a74;
            --audit-gold: #d4a753;
            --audit-surface: #f8fafc;
            --audit-border: #e2e8f0;
        }

        .audit-page {
            padding: 22px 24px 36px;
            background: var(--audit-surface);
            min-height: calc(100vh - 70px);
        }

        /* Executive Hero Header */
        .audit-hero {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 60%, #2d8a74 100%);
            border-radius: 22px;
            padding: 24px 26px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 14px 34px rgba(26, 77, 46, 0.16);
            margin-bottom: 22px;
        }

        .audit-hero::after {
            content: '';
            position: absolute;
            top: -50px;
            left: -50px;
            width: 210px;
            height: 210px;
            border-radius: 50%;
            background: rgba(212, 167, 83, 0.22);
            pointer-events: none;
        }

        .audit-pill-readonly {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #ffffff;
            padding: 5px 13px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .btn-audit-csv {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: linear-gradient(135deg, #d4a753 0%, #c08f34 100%);
            color: #ffffff;
            border: none;
            border-radius: 14px;
            padding: 11px 20px;
            font-weight: 700;
            font-size: 0.9rem;
            text-decoration: none;
            box-shadow: 0 8px 20px rgba(212, 167, 83, 0.32);
            transition: transform 0.2s ease, box-shadow 0.2s ease, color 0.2s ease;
        }

        .btn-audit-csv:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(212, 167, 83, 0.42);
            color: #ffffff;
        }

        .btn-audit-back {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.14);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.28);
            border-radius: 14px;
            padding: 10px 16px;
            font-weight: 700;
            font-size: 0.88rem;
            text-decoration: none;
            transition: background 0.2s ease, color 0.2s ease;
        }

        .btn-audit-back:hover {
            background: rgba(255, 255, 255, 0.24);
            color: #ffffff;
        }

        /* KPI Cards */
        .audit-kpi-card {
            background: #ffffff;
            border-radius: 18px;
            padding: 18px 20px;
            border: 1px solid var(--audit-border);
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.04);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            height: 100%;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }

        .audit-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 26px rgba(13, 148, 136, 0.09);
            border-color: rgba(13, 148, 136, 0.3);
        }

        .audit-kpi-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .kpi-icon-emerald { background: #dcfce7; color: #1a4d2e; }
        .kpi-icon-teal { background: #ccfbf1; color: #0d9488; }
        .kpi-icon-gold { background: #fef3c7; color: #b45309; }
        .kpi-icon-rose { background: #ffe4e6; color: #be123c; }

        .audit-kpi-value {
            font-size: 1.55rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.15;
            font-variant-numeric: tabular-nums;
        }

        .audit-kpi-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: #64748b;
            margin-top: 4px;
        }

        /* Filter Panel */
        .audit-filter-card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid var(--audit-border);
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.04);
            padding: 18px 20px;
            margin-bottom: 20px;
        }

        .audit-filter-card .form-label {
            font-size: 0.78rem;
            font-weight: 700;
            color: #475569;
            margin-bottom: 5px;
        }

        .audit-filter-card .form-control,
        .audit-filter-card .form-select {
            border-radius: 12px;
            border-color: #cbd5e1;
            font-size: 0.86rem;
            padding-top: 0.5rem;
            padding-bottom: 0.5rem;
        }

        .audit-filter-card .form-control:focus,
        .audit-filter-card .form-select:focus {
            border-color: var(--audit-teal);
            box-shadow: 0 0 0 0.2rem rgba(13, 148, 136, 0.14);
        }

        /* Data Surface */
        .audit-table-card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid var(--audit-border);
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }

        .audit-table {
            margin-bottom: 0;
            vertical-align: middle;
        }

        .audit-table thead th {
            background: #f8fafc;
            color: #334155;
            font-size: 0.78rem;
            font-weight: 800;
            border-bottom: 1px solid var(--audit-border);
            padding: 14px 16px;
            white-space: nowrap;
        }

        .audit-table tbody td {
            padding: 14px 16px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.87rem;
            color: #1e293b;
        }

        .audit-table tbody tr:hover {
            background: #f8fafc;
        }

        /* Actor Avatar */
        .audit-actor-avatar {
            width: 36px;
            height: 36px;
            border-radius: 12px;
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 100%);
            color: #ffffff;
            font-weight: 800;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .audit-role-badge {
            display: inline-block;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
        }

        .role-owner { background: #fef3c7; color: #92400e; }
        .role-supervisor { background: #e0f2fe; color: #075985; }
        .role-system { background: #f1f5f9; color: #475569; }

        /* Semantic Pills */
        .audit-module-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #e2e8f0;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .audit-action-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .audit-badge-success { background: #dcfce7; color: #166534; }
        .audit-badge-danger { background: #fee2e2; color: #991b1b; }
        .audit-badge-warning { background: #fef3c7; color: #92400e; }
        .audit-badge-teal { background: #ccfbf1; color: #115e59; }
        .audit-badge-slate { background: #e2e8f0; color: #334155; }

        .audit-ip-badge {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.76rem;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #475569;
            padding: 3px 8px;
            border-radius: 8px;
            direction: ltr;
            display: inline-block;
        }

        .btn-audit-details {
            background: #f0fdfa;
            color: #0f766e;
            border: 1px solid #99f6e4;
            border-radius: 10px;
            padding: 6px 12px;
            font-size: 0.8rem;
            font-weight: 700;
            transition: all 0.18s ease;
        }

        .btn-audit-details:hover {
            background: #0d9488;
            border-color: #0d9488;
            color: #ffffff;
        }

        /* Mobile Cards */
        .audit-mobile-card {
            background: #ffffff;
            border: 1px solid var(--audit-border);
            border-radius: 16px;
            padding: 15px;
            margin-bottom: 12px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }

        /* Details Modal (Bulletproof Flex-Scrollable Architecture) */
        #auditDetailsModal .modal-dialog {
            max-height: calc(100vh - 2rem);
        }

        #auditDetailsModal .modal-content {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            max-height: calc(100vh - 2rem);
            display: flex;
            flex-direction: column;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.2);
        }

        #auditDetailsModal .modal-header,
        #auditDetailsModal .modal-footer {
            flex-shrink: 0;
        }

        #auditDetailsModal .modal-body {
            flex: 1 1 auto;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        .audit-modal-header {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 100%);
            color: #ffffff;
            padding: 18px 22px;
        }

        .audit-diff-table-wrap {
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            overflow: hidden;
        }

        .audit-diff-table {
            margin-bottom: 0;
            font-size: 0.83rem;
        }

        .audit-diff-table thead th {
            background: #f8fafc;
            color: #334155;
            font-weight: 800;
            padding: 10px 14px;
            border-bottom: 1px solid #e2e8f0;
        }

        .audit-diff-table tbody td {
            padding: 10px 14px;
            vertical-align: top;
            border-bottom: 1px solid #f1f5f9;
            word-break: break-word;
        }

        .audit-diff-cell-old {
            background: #fff1f2;
            color: #9f1239;
        }

        .audit-diff-cell-new {
            background: #ecfdf5;
            color: #065f46;
        }

        .audit-chip-val {
            display: inline-flex;
            align-items: center;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 700;
            margin: 2px 0 2px 4px;
            background: rgba(15, 23, 42, 0.06);
            color: inherit;
        }

        .audit-diff-panel {
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            overflow: hidden;
            height: 100%;
        }

        .audit-diff-header {
            padding: 10px 14px;
            font-weight: 800;
            font-size: 0.84rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .audit-diff-old-header {
            background: #fff1f2;
            color: #9f1239;
            border-bottom: 1px solid #fecdd3;
        }

        .audit-diff-new-header {
            background: #ecfdf5;
            color: #065f46;
            border-bottom: 1px solid #a7f3d0;
        }

        .audit-diff-row {
            padding: 9px 14px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.83rem;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            word-break: break-word;
        }

        .audit-diff-row:last-child {
            border-bottom: none;
        }

        .audit-diff-key {
            font-weight: 700;
            color: #334155;
            flex-shrink: 0;
        }

        .audit-diff-val {
            color: #0f172a;
            text-align: left;
            direction: auto;
            font-size: 0.82rem;
        }

        @media (max-width: 767.98px) {
            .audit-page {
                padding: 14px 12px 28px;
            }

            .audit-hero {
                padding: 18px 16px;
                border-radius: 18px;
            }
        }
    </style>
@endsection

@section('content')
    <div class="audit-page">
        {{-- Executive Hero Header --}}
        <div class="audit-hero">
            <div class="row align-items-center g-3 position-relative" style="z-index: 1;">
                <div class="col-lg-7">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="audit-pill-readonly">
                            <i class="fa-solid fa-shield-halved" style="color: #fde68a;"></i>
                            <span>الرقابة والتدقيق الإداري — ورتّل</span>
                        </span>
                        <span class="audit-pill-readonly">
                            <i class="fa-solid fa-lock" style="color: #99f6e4;"></i>
                            <span>سجل للقراءة فقط (Append-Only)</span>
                        </span>
                    </div>
                    <h3 class="fw-bold mb-1 text-white">سجل التدقيق والنشاط</h3>
                    <p class="mb-0 small opacity-75">
                        توثيق مركزي دقيق لكافة عمليات الإدارة والمشرفين، تغييرات الصلاحيات، الاعتمادات المالية، وعمليات التصدير.
                    </p>
                </div>
                <div class="col-lg-5 d-flex flex-wrap gap-2 justify-content-lg-end">
                    @canPerm('supervisors', 'view')
                        <a href="{{ route('admin.supervisors.index') }}" class="btn-audit-back">
                            <i class="fa-solid fa-user-shield"></i>
                            <span>إدارة المشرفين</span>
                        </a>
                    @endcanPerm
                    <a href="{{ route('admin.audit-logs.export', request()->query()) }}" class="btn-audit-csv">
                        <i class="fa-solid fa-file-csv"></i>
                        <span>تصدير CSV</span>
                    </a>
                </div>
            </div>
        </div>

        @if (! empty($hiddenFields))
            <div class="alert alert-info border-0 rounded-4 shadow-sm d-flex align-items-center gap-2 mb-3 py-2 px-3 small">
                <i class="fa-solid fa-eye-slash text-primary"></i>
                <span>يتم تطبيق قواعد إخفاء البيانات الحساسة تلقائياً على تفاصيل هذا السجل وفقاً لصلاحيات حسابك.</span>
            </div>
        @endif

        {{-- 4 Compact Executive KPI Cards --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="audit-kpi-card">
                    <div>
                        <div class="audit-kpi-value">{{ number_format($stats['total_logs']) }}</div>
                        <div class="audit-kpi-label">إجمالي العمليات المسجلة</div>
                    </div>
                    <div class="audit-kpi-icon kpi-icon-emerald">
                        <i class="fa-solid fa-clipboard-check"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="audit-kpi-card">
                    <div>
                        <div class="audit-kpi-value">{{ number_format($stats['today_logs']) }}</div>
                        <div class="audit-kpi-label">عمليات اليوم</div>
                    </div>
                    <div class="audit-kpi-icon kpi-icon-teal">
                        <i class="fa-solid fa-calendar-day"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="audit-kpi-card">
                    <div>
                        <div class="audit-kpi-value">{{ number_format($stats['active_actors_today']) }}</div>
                        <div class="audit-kpi-label">المستخدمون النشطون اليوم</div>
                    </div>
                    <div class="audit-kpi-icon kpi-icon-gold">
                        <i class="fa-solid fa-users-viewfinder"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="audit-kpi-card">
                    <div>
                        <div class="audit-kpi-value">{{ number_format($stats['sensitive_logs']) }}</div>
                        <div class="audit-kpi-label">العمليات المالية والإدارية الحساسة</div>
                    </div>
                    <div class="audit-kpi-icon kpi-icon-rose">
                        <i class="fa-solid fa-shield-virus"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- Server-Side Filter Bar --}}
        <div class="audit-filter-card">
            <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-6 col-xl-3">
                    <label for="auditSearch" class="form-label">بحث في السجل</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 rounded-start-3">
                            <i class="fa-solid fa-magnifying-glass text-muted"></i>
                        </span>
                        <input type="text" id="auditSearch" name="search" value="{{ $filters['search'] }}"
                            class="form-control border-start-0"
                            placeholder="الوصف، اسم المستخدم، العنصر، IP...">
                    </div>
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label for="auditActor" class="form-label">المستخدم (الفاعل)</label>
                    <select id="auditActor" name="actor_id" class="form-select">
                        <option value="all">جميع المستخدمين</option>
                        @foreach ($actors as $actorOption)
                            <option value="{{ $actorOption->id }}" {{ (string) $filters['actor_id'] === (string) $actorOption->id ? 'selected' : '' }}>
                                {{ $actorOption->name }} ({{ $actorOption->role === 'admin' ? 'مالك' : 'مشرف' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label for="auditModule" class="form-label">الوحدة (القسم)</label>
                    <select id="auditModule" name="module" class="form-select">
                        <option value="all">جميع الوحدات</option>
                        @foreach ($moduleOptions as $modKey => $modLabel)
                            <option value="{{ $modKey }}" {{ $filters['module'] === $modKey ? 'selected' : '' }}>
                                {{ $modLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label for="auditAction" class="form-label">نوع الإجراء</label>
                    <select id="auditAction" name="action" class="form-select">
                        <option value="all">جميع الإجراءات</option>
                        @foreach ($actionOptions as $actKey => $actLabel)
                            <option value="{{ $actKey }}" {{ $filters['action'] === $actKey ? 'selected' : '' }}>
                                {{ $actLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-xl-1">
                    <label for="auditPerPage" class="form-label">العرض</label>
                    <select id="auditPerPage" name="per_page" class="form-select">
                        @foreach ($allowedPerPage as $size)
                            <option value="{{ $size }}" {{ (int) $filters['per_page'] === $size ? 'selected' : '' }}>
                                {{ $size }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label for="auditDateFrom" class="form-label">من تاريخ</label>
                    <input type="date" id="auditDateFrom" name="date_from" value="{{ $filters['date_from'] }}"
                        class="form-control">
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label for="auditDateTo" class="form-label">إلى تاريخ</label>
                    <input type="date" id="auditDateTo" name="date_to" value="{{ $filters['date_to'] }}"
                        class="form-control">
                </div>

                <div class="col-12 col-md-6 col-xl-8 d-flex flex-wrap gap-2 justify-content-md-end">
                    <button type="submit" class="btn px-4 rounded-3 fw-bold text-white"
                        style="background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 100%); border: none;">
                        <i class="fa-solid fa-filter ms-1"></i>
                        تطبيق التصفية
                    </button>
                    <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-secondary px-3 rounded-3 fw-bold">
                        <i class="fa-solid fa-rotate-right ms-1"></i>
                        إعادة تعيين
                    </a>
                </div>
            </form>
        </div>

        {{-- Desktop Table (d-none d-lg-block) --}}
        <div class="audit-table-card d-none d-lg-block">
            <div class="table-responsive">
                <table class="table audit-table">
                    <thead>
                        <tr>
                            <th>التوقيت</th>
                            <th>المستخدم</th>
                            <th>الوحدة والإجراء</th>
                            <th>الوصف والعنصر المتأثر</th>
                            <th>عنوان IP</th>
                            <th class="text-center">التفاصيل</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            @php
                                $item = $log->display;
                                $roleClass = $item->actor_role === 'admin'
                                    ? 'role-owner'
                                    : ($item->actor_role === 'supervisor' ? 'role-supervisor' : 'role-system');
                            @endphp
                            <tr>
                                <td style="white-space: nowrap;">
                                    <div class="fw-bold text-dark small">{{ $item->created_at_formatted }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $item->created_at_human }}</div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="audit-actor-avatar">{{ mb_substr($item->actor_name, 0, 1, 'UTF-8') }}</span>
                                        <div>
                                            <div class="fw-bold text-dark small">{{ $item->actor_name }}</div>
                                            <span class="audit-role-badge {{ $roleClass }}">{{ $item->actor_role_label }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column align-items-start gap-1">
                                        <span class="audit-module-pill">{{ $item->module_label }}</span>
                                        <span class="audit-action-pill {{ $item->action_badge_class }}">{{ $item->action_label }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $item->description }}</div>
                                    @if ($item->subject_label)
                                        <div class="text-muted small mt-1">
                                            <i class="fa-solid fa-tag ms-1 opacity-75"></i>
                                            {{ $item->subject_label }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="audit-ip-badge">{{ $item->ip_address }}</span>
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;" title="{{ $item->user_agent }}">
                                        <i class="fa-solid fa-desktop ms-1 opacity-75"></i>{{ $item->user_agent_summary }}
                                    </div>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-audit-details open-audit-details-btn"
                                        data-audit-id="{{ $item->id }}">
                                        <i class="fa-regular fa-eye ms-1"></i>
                                        التفاصيل
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="fa-solid fa-clipboard-list fs-1 opacity-25 d-block mb-3"></i>
                                        <div class="fw-bold mb-1">لا توجد سجلات مطابقة لمعايير البحث</div>
                                        <div class="small">جرّب تعديل الفلاتر أو إعادة تعيين البحث لعرض كامل السجل.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->total() > 0)
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 px-4 py-3 border-top bg-light">
                    <div class="small text-muted fw-semibold">
                        عرض {{ $logs->firstItem() }} إلى {{ $logs->lastItem() }} من أصل {{ number_format($logs->total()) }} سجل
                    </div>
                    <div>
                        {{ $logs->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            @endif
        </div>

        {{-- Mobile Stacked Cards (d-block d-lg-none) --}}
        <div class="d-block d-lg-none">
            @forelse ($logs as $log)
                @php
                    $item = $log->display;
                    $roleClass = $item->actor_role === 'admin'
                        ? 'role-owner'
                        : ($item->actor_role === 'supervisor' ? 'role-supervisor' : 'role-system');
                @endphp
                <div class="audit-mobile-card">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="audit-actor-avatar">{{ mb_substr($item->actor_name, 0, 1, 'UTF-8') }}</span>
                            <div>
                                <div class="fw-bold text-dark small">{{ $item->actor_name }}</div>
                                <span class="audit-role-badge {{ $roleClass }}">{{ $item->actor_role_label }}</span>
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="small fw-bold text-dark">{{ $item->created_at_formatted }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $item->created_at_human }}</div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-1 mb-2">
                        <span class="audit-module-pill">{{ $item->module_label }}</span>
                        <span class="audit-action-pill {{ $item->action_badge_class }}">{{ $item->action_label }}</span>
                    </div>

                    <div class="fw-semibold text-dark small mb-1">{{ $item->description }}</div>

                    @if ($item->subject_label)
                        <div class="text-muted small mb-2">
                            <i class="fa-solid fa-tag ms-1"></i>{{ $item->subject_label }}
                        </div>
                    @endif

                    <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-2 gap-2">
                        <div>
                            <span class="audit-ip-badge">{{ $item->ip_address }}</span>
                            <div class="text-muted mt-1" style="font-size: 0.7rem;" title="{{ $item->user_agent }}">{{ $item->user_agent_summary }}</div>
                        </div>
                        <button type="button" class="btn btn-audit-details open-audit-details-btn"
                            data-audit-id="{{ $item->id }}">
                            <i class="fa-regular fa-eye ms-1"></i>
                            عرض التفاصيل
                        </button>
                    </div>
                </div>
            @empty
                <div class="audit-mobile-card text-center py-5">
                    <i class="fa-solid fa-clipboard-list fs-1 text-muted opacity-25 d-block mb-3"></i>
                    <div class="fw-bold text-dark mb-1">لا توجد سجلات مطابقة</div>
                    <div class="small text-muted">جرّب تعديل معايير البحث أو إعادة التعيين.</div>
                </div>
            @endforelse

            @if ($logs->total() > 0)
                <div class="d-flex flex-column align-items-center gap-2 mt-3">
                    <div class="small text-muted fw-semibold">
                        عرض {{ $logs->firstItem() }} إلى {{ $logs->lastItem() }} من أصل {{ number_format($logs->total()) }} سجل
                    </div>
                    {{ $logs->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection

@section('modals')
    {{-- Scrollable Read-Only Audit Details Modal --}}
    <div class="modal fade" id="auditDetailsModal" tabindex="-1" aria-labelledby="auditDetailsModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header audit-modal-header border-0">
                    <div>
                        <h5 class="modal-title fw-bold mb-1" id="auditDetailsModalTitle">
                            <i class="fa-solid fa-clipboard-list ms-2"></i>
                            تفاصيل سجل التدقيق
                        </h5>
                        <div class="small opacity-75" id="auditModalMetaSubtitle"></div>
                    </div>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>

                <div class="modal-body p-4 bg-light">
                    {{-- Summary Strip --}}
                    <div class="bg-white rounded-4 border p-3 mb-3">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2" id="auditModalPills"></div>
                        <div class="fw-bold text-dark mb-1" id="auditModalDescription"></div>
                        <div class="small text-muted" id="auditModalSubject"></div>
                    </div>

                    {{-- 3-Column Visual Diff Table for Updates --}}
                    <div class="audit-diff-table-wrap mb-3 d-none" id="auditModalUpdateDiffSection">
                        <div class="table-responsive">
                            <table class="table audit-diff-table">
                                <thead>
                                    <tr>
                                        <th style="width: 26%;">الحقل</th>
                                        <th style="width: 37%; color: #9f1239;">
                                            <i class="fa-solid fa-clock-rotate-left ms-1"></i>القيمة السابقة
                                        </th>
                                        <th style="width: 37%; color: #065f46;">
                                            <i class="fa-solid fa-circle-check ms-1"></i>القيمة الجديدة
                                        </th>
                                    </tr>
                                </thead>
                                <tbody id="auditModalDiffTableBody"></tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Single-Snapshot Summary Card (Create / Delete / Auth / Export) --}}
                    <div class="audit-diff-panel mb-3 d-none" id="auditModalSnapshotSection">
                        <div class="audit-diff-header" id="auditModalSnapshotHeader"></div>
                        <div id="auditModalSnapshotBody"></div>
                    </div>

                    <div class="alert alert-light border rounded-4 small text-muted text-center d-none mb-3" id="auditModalNoDiff">
                        <i class="fa-solid fa-circle-info ms-1 text-teal"></i>
                        لا توجد تفاصيل حقول إضافية مسجلة لهذا الحدث.
                    </div>

                    {{-- Technical Metadata --}}
                    <div class="bg-white rounded-4 border p-3">
                        <div class="fw-bold small text-dark mb-2">
                            <i class="fa-solid fa-network-wired ms-1 text-muted"></i>
                            البيانات التقنية للجلسة
                        </div>
                        <div class="row g-2 small">
                            <div class="col-sm-4">
                                <span class="text-muted">عنوان IP:</span>
                                <span class="audit-ip-badge ms-1" id="auditModalIp"></span>
                            </div>
                            <div class="col-sm-4">
                                <span class="text-muted">المتصفح / النظام:</span>
                                <span class="fw-bold text-dark ms-1" id="auditModalUaSummary"></span>
                            </div>
                            <div class="col-sm-4">
                                <span class="text-muted">التوقيت:</span>
                                <span class="fw-bold text-dark ms-1" id="auditModalTimestamp"></span>
                            </div>
                            <div class="col-12 mt-2">
                                <div class="text-muted mb-1">معرّف المتصفح الكامل (User Agent):</div>
                                <div class="p-2 rounded-3 bg-light border small text-break" dir="ltr" id="auditModalUa"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top">
                    <span class="me-auto small text-muted">
                        <i class="fa-solid fa-lock ms-1"></i>
                        سجل تدقيق محمي للقراءة فقط
                    </span>
                    <button type="button" class="btn btn-secondary rounded-3 px-4 fw-bold" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            const auditPayload = @json($logsPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
            const fieldLabelsMap = @json($fieldLabels ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
            const modalEl = document.getElementById('auditDetailsModal');
            if (!modalEl) return;

            const modal = new bootstrap.Modal(modalEl);

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function renderValueFragment(val) {
                const wrap = document.createElement('div');
                if (val === null || val === undefined || val === '') {
                    wrap.textContent = '—';
                    return wrap;
                }
                if (typeof val === 'boolean') {
                    wrap.textContent = val ? 'نعم' : 'لا';
                    return wrap;
                }
                if (Array.isArray(val)) {
                    if (val.length === 0) {
                        wrap.textContent = '—';
                        return wrap;
                    }
                    val.forEach((item) => {
                        const chip = document.createElement('span');
                        chip.className = 'audit-chip-val';
                        chip.textContent = typeof item === 'object' ? JSON.stringify(item) : String(item);
                        wrap.appendChild(chip);
                    });
                    return wrap;
                }
                if (typeof val === 'object') {
                    const keys = Object.keys(val);
                    if (keys.length === 0) {
                        wrap.textContent = '—';
                        return wrap;
                    }
                    keys.forEach((k) => {
                        const line = document.createElement('div');
                        const lbl = fieldLabelsMap[k] || k;
                        const subVal = Array.isArray(val[k]) ? val[k].join('، ') : String(val[k] ?? '—');
                        line.textContent = lbl + ': ' + subVal;
                        wrap.appendChild(line);
                    });
                    return wrap;
                }
                wrap.textContent = String(val);
                return wrap;
            }

            function renderUpdateDiffTable(diffRows) {
                const tbody = document.getElementById('auditModalDiffTableBody');
                tbody.innerHTML = '';
                (diffRows || []).forEach((row) => {
                    const tr = document.createElement('tr');

                    const tdField = document.createElement('td');
                    tdField.className = 'fw-bold text-dark';
                    tdField.textContent = row.label || fieldLabelsMap[row.key] || row.key;

                    const tdOld = document.createElement('td');
                    tdOld.className = 'audit-diff-cell-old';
                    tdOld.appendChild(renderValueFragment(row.old));

                    const tdNew = document.createElement('td');
                    tdNew.className = 'audit-diff-cell-new';
                    tdNew.appendChild(renderValueFragment(row.new));

                    tr.appendChild(tdField);
                    tr.appendChild(tdOld);
                    tr.appendChild(tdNew);
                    tbody.appendChild(tr);
                });
            }

            function renderSnapshotSummary(data, isDeletionSnapshot) {
                const header = document.getElementById('auditModalSnapshotHeader');
                const body = document.getElementById('auditModalSnapshotBody');
                header.className = 'audit-diff-header ' + (isDeletionSnapshot ? 'audit-diff-old-header' : 'audit-diff-new-header');
                header.innerHTML = isDeletionSnapshot
                    ? '<i class="fa-solid fa-trash-can"></i><span>بيانات السجل المحذوف (Snapshot)</span>'
                    : '<i class="fa-solid fa-list-check"></i><span>تفاصيل البيانات المسجلة</span>';

                body.innerHTML = '';
                Object.keys(data || {}).forEach((key) => {
                    const row = document.createElement('div');
                    row.className = 'audit-diff-row';

                    const keySpan = document.createElement('span');
                    keySpan.className = 'audit-diff-key';
                    keySpan.textContent = fieldLabelsMap[key] || key;

                    const valSpan = document.createElement('div');
                    valSpan.className = 'audit-diff-val';
                    valSpan.appendChild(renderValueFragment(data[key]));

                    row.appendChild(keySpan);
                    row.appendChild(valSpan);
                    body.appendChild(row);
                });
            }

            document.querySelectorAll('.open-audit-details-btn').forEach((btn) => {
                btn.addEventListener('click', function () {
                    const id = this.getAttribute('data-audit-id');
                    const record = auditPayload[id];
                    if (!record) return;

                    document.getElementById('auditDetailsModalTitle').textContent = 'تفاصيل سجل التدقيق #' + record.id;
                    document.getElementById('auditModalMetaSubtitle').textContent =
                        record.actor_name + ' (' + record.actor_role_label + ') • ' + record.created_at_formatted + ' (' + record.created_at_human + ')';

                    const pillsHtml =
                        '<span class="audit-module-pill">' + escapeHtml(record.module_label) + '</span>' +
                        '<span class="audit-action-pill ' + escapeHtml(record.action_badge_class) + '">' + escapeHtml(record.action_label) + '</span>';
                    document.getElementById('auditModalPills').innerHTML = pillsHtml;

                    document.getElementById('auditModalDescription').textContent = record.description || '—';
                    const subjectEl = document.getElementById('auditModalSubject');
                    if (record.subject_label) {
                        subjectEl.textContent = 'العنصر المتأثر: ' + record.subject_label;
                        subjectEl.classList.remove('d-none');
                    } else {
                        subjectEl.textContent = '';
                        subjectEl.classList.add('d-none');
                    }

                    const updateDiffSection = document.getElementById('auditModalUpdateDiffSection');
                    const snapshotSection = document.getElementById('auditModalSnapshotSection');
                    const noDiff = document.getElementById('auditModalNoDiff');

                    updateDiffSection.classList.add('d-none');
                    snapshotSection.classList.add('d-none');
                    noDiff.classList.add('d-none');

                    if (record.is_update_diff && (record.diff_rows || []).length > 0) {
                        updateDiffSection.classList.remove('d-none');
                        renderUpdateDiffTable(record.diff_rows);
                    } else if (record.has_diff) {
                        snapshotSection.classList.remove('d-none');
                        const isOldOnly = !record.new_values && !!record.old_values;
                        renderSnapshotSummary(isOldOnly ? record.old_values : record.new_values, isOldOnly);
                    } else {
                        noDiff.classList.remove('d-none');
                    }

                    document.getElementById('auditModalIp').textContent = record.ip_address || '—';
                    document.getElementById('auditModalUaSummary').textContent = record.user_agent_summary || '—';
                    document.getElementById('auditModalTimestamp').textContent = record.created_at_formatted || '—';
                    document.getElementById('auditModalUa').textContent = record.user_agent || '—';

                    modal.show();
                });
            });
        })();
    </script>
@endsection

