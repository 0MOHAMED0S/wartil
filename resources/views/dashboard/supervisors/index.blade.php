@extends('dashboard.layouts.master')

@section('title')
    <div class="d-flex align-items-center gap-2">
        <span class="fw-bold fs-5" style="color: #1a4d2e;">إدارة المشرفين والصلاحيات</span>
    </div>
@endsection

@section('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        :root {
            --sup-dark: #1a4d2e;
            --sup-teal: #0d9488;
            --sup-emerald: #2d8a74;
            --sup-gold: #d4a753;
            --sup-bg: #f8fafc;
            --sup-border: #e2e8f0;
            --sup-muted: #64748b;
        }

        .sup-page {
            padding: 22px 24px 48px;
            background: var(--sup-bg);
            min-height: calc(100vh - 70px);
            overflow-x: hidden;
        }

        /* ============================================================
           EXECUTIVE BUTTON SYSTEM
           ============================================================ */
        .btn-wartil-primary {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 100%);
            color: #ffffff !important;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.88rem;
            padding: 9px 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            white-space: nowrap;
            box-shadow: 0 6px 16px rgba(13, 148, 136, 0.24);
            transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-wartil-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(13, 148, 136, 0.34);
            filter: brightness(1.04);
            color: #ffffff !important;
        }

        .btn-wartil-primary:active {
            transform: translateY(0);
        }

        .btn-wartil-primary.btn-sm-exec {
            padding: 7px 14px;
            font-size: 0.82rem;
            border-radius: 10px;
        }

        .btn-wartil-gold {
            background: #fdf5e6;
            color: #b45309 !important;
            border: 1.5px solid #d4a753;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.88rem;
            padding: 9px 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            white-space: nowrap;
            transition: all 0.2s ease;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-wartil-gold:hover {
            background: #d4a753;
            border-color: #d4a753;
            color: #ffffff !important;
            transform: translateY(-1px);
            box-shadow: 0 8px 18px rgba(212, 167, 83, 0.28);
        }

        .btn-wartil-hero-cta {
            background: #ffffff;
            color: #1a4d2e !important;
            border: 1.5px solid rgba(255, 255, 255, 0.9);
            border-radius: 12px;
            font-weight: 800;
            font-size: 0.88rem;
            padding: 9px 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            white-space: nowrap;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.16);
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .btn-wartil-hero-cta:hover {
            background: #f0fdfa;
            color: #0f766e !important;
            transform: translateY(-1px);
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.22);
        }

        .btn-wartil-ghost {
            background: #f1f5f9;
            color: #334155 !important;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.86rem;
            padding: 8px 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            white-space: nowrap;
            transition: all 0.18s ease;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-wartil-ghost:hover {
            background: #e2e8f0;
            color: #0f172a !important;
        }

        /* Soft-Tinted Labeled Buttons (Card bars, Mobile cards, Modals) */
        .btn-soft {
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.8rem;
            padding: 7px 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            white-space: nowrap;
            border: 1px solid transparent;
            transition: all 0.18s ease;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-soft-teal { background: #f0fdfa; color: #0d9488; border-color: #99f6e4; }
        .btn-soft-teal:hover { background: #0d9488; color: #ffffff; border-color: #0d9488; }

        .btn-soft-indigo { background: #eef2ff; color: #4f46e5; border-color: #c7d2fe; }
        .btn-soft-indigo:hover { background: #4f46e5; color: #ffffff; border-color: #4f46e5; }

        .btn-soft-amber { background: #fffbeb; color: #d97706; border-color: #fde68a; }
        .btn-soft-amber:hover { background: #d97706; color: #ffffff; border-color: #d97706; }

        .btn-soft-emerald { background: #ecfdf5; color: #059669; border-color: #a7f3d0; }
        .btn-soft-emerald:hover { background: #059669; color: #ffffff; border-color: #059669; }

        .btn-soft-rose { background: #fff1f2; color: #e11d48; border-color: #fecdd3; }
        .btn-soft-rose:hover { background: #e11d48; color: #ffffff; border-color: #e11d48; }

        .btn-soft-slate { background: #f1f5f9; color: #475569; border-color: #cbd5e1; }
        .btn-soft-slate:hover { background: #475569; color: #ffffff; border-color: #475569; }

        /* Fixed 36x36 Soft-Tinted Action Icon Buttons */
        .btn-action-icon {
            width: 36px;
            height: 36px;
            padding: 0;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.88rem;
            border: 1px solid transparent;
            transition: transform 0.18s ease, background-color 0.18s ease, color 0.18s ease, border-color 0.18s ease;
            flex-shrink: 0;
            cursor: pointer;
        }

        .btn-action-icon:hover:not(:disabled) {
            transform: translateY(-1px);
        }

        .action-edit { background: #f0fdfa; color: #0d9488; border-color: #ccfbf1; }
        .action-edit:hover { background: #0d9488; color: #ffffff; border-color: #0d9488; }

        .action-preview { background: #eef2ff; color: #4f46e5; border-color: #e0e7ff; }
        .action-preview:hover { background: #4f46e5; color: #ffffff; border-color: #4f46e5; }

        .action-invite { background: #fffbeb; color: #d97706; border-color: #fef3c7; }
        .action-invite:hover { background: #d97706; color: #ffffff; border-color: #d97706; }

        .action-suspend { background: #fff1f2; color: #e11d48; border-color: #ffe4e6; }
        .action-suspend:hover { background: #e11d48; color: #ffffff; border-color: #e11d48; }

        .action-activate { background: #ecfdf5; color: #059669; border-color: #d1fae5; }
        .action-activate:hover { background: #059669; color: #ffffff; border-color: #059669; }

        .action-archive { background: #f1f5f9; color: #475569; border-color: #e2e8f0; }
        .action-archive:hover { background: #475569; color: #ffffff; border-color: #475569; }

        .action-delete,
        .btn-action-icon.btn-soft-danger { background: #fff1f2; color: #e11d48; border-color: #fecdd3; }
        .action-delete:hover:not(:disabled),
        .btn-action-icon.btn-soft-danger:hover:not(:disabled) { background: #e11d48; color: #ffffff; border-color: #e11d48; }

        .action-locked {
            background: #f1f5f9;
            color: #94a3b8;
            border: 1px dashed #cbd5e1;
            cursor: not-allowed;
        }

        @keyframes kpiPulseHighlight {
            0% { transform: scale(1); }
            40% { transform: scale(1.12); color: #0d9488; }
            100% { transform: scale(1); }
        }

        .kpi-pulse {
            display: inline-block;
            animation: kpiPulseHighlight 0.45s ease;
        }

        .row-fade-out {
            opacity: 0 !important;
            transform: translateX(18px);
            transition: opacity 0.28s ease, transform 0.28s ease;
            pointer-events: none;
        }

        /* ============================================================
           HERO, KPI STRIP, TABS & GUIDANCE
           ============================================================ */
        .sup-hero {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 100%);
            border-radius: 22px;
            padding: 24px 26px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 14px 34px rgba(26, 77, 46, 0.16);
            margin-bottom: 22px;
        }

        .sup-hero::after {
            content: '';
            position: absolute;
            top: -45px;
            left: -45px;
            width: 190px;
            height: 190px;
            border-radius: 50%;
            background: rgba(212, 167, 83, 0.2);
            pointer-events: none;
        }

        .kpi-card {
            background: #ffffff;
            border-radius: 18px;
            padding: 18px 20px;
            border: 1px solid var(--sup-border);
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.04);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            height: 100%;
            transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
        }

        .kpi-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 28px rgba(13, 148, 136, 0.09);
            border-color: rgba(13, 148, 136, 0.32);
        }

        .kpi-value {
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
        }

        .kpi-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .kpi-teal { background: #ccfbf1; color: #0d9488; }
        .kpi-green { background: #dcfce7; color: #1a4d2e; }
        .kpi-amber { background: #fef3c7; color: #b45309; }
        .kpi-slate { background: #f1f5f9; color: #334155; }

        .sup-tabs-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            background: #ffffff;
            padding: 8px;
            border-radius: 16px;
            border: 1px solid var(--sup-border);
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.03);
            margin-bottom: 16px;
        }

        .sup-tab-link {
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.9rem;
            color: #475569;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
            transition: all 0.22s ease;
        }

        .sup-tab-link:hover {
            background: #f0fdfa;
            color: #0d9488;
        }

        .sup-tab-link.active {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 100%);
            color: #ffffff;
            box-shadow: 0 6px 16px rgba(13, 148, 136, 0.24);
        }

        .guidance-strip {
            background: linear-gradient(135deg, #f0fdfa 0%, #fffbeb 100%);
            border: 1px solid rgba(13, 148, 136, 0.22);
            border-right: 4px solid #d4a753;
            border-radius: 14px;
            padding: 12px 16px;
            margin-bottom: 18px;
        }

        .guidance-toggle-btn {
            background: transparent;
            border: none;
            padding: 0;
            width: 100%;
            text-align: right;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-weight: 800;
            color: #1a4d2e;
            font-size: 0.9rem;
        }

        .exec-card {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid var(--sup-border);
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }

        .filter-toolbar {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid var(--sup-border);
            padding: 16px 18px;
            margin-bottom: 18px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
        }

        .filter-toolbar .form-control,
        .filter-toolbar .form-select {
            border-radius: 10px;
            border-color: #e2e8f0;
            background-color: #f8fafc;
            font-size: 0.84rem;
            font-weight: 600;
        }

        .filter-toolbar .form-control:focus,
        .filter-toolbar .form-select:focus {
            background-color: #ffffff;
            border-color: #0d9488;
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
        }

        .sup-avatar-badge {
            width: 42px;
            height: 42px;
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

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-active { background: #dcfce7; color: #166534; }
        .status-invited { background: #fef3c7; color: #92400e; }
        .status-suspended { background: #fee2e2; color: #991b1b; }
        .status-archived { background: #e2e8f0; color: #475569; }

        .role-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #f0fdfa;
            color: #0f766e;
            border: 1px solid #99f6e4;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 700;
        }

        .invite-copy-banner {
            background: linear-gradient(135deg, #f0fdfa 0%, #ecfdf5 100%);
            border: 1.5px solid #5eead4;
            border-radius: 16px;
            padding: 16px 18px;
            margin-bottom: 18px;
        }

        .field-hint {
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 4px;
        }

        /* ============================================================
           BULLETPROOF SCROLLABLE EXECUTIVE MODAL ARCHITECTURE
           ============================================================ */
        .sup-modal .modal-dialog {
            max-height: calc(100vh - 2rem);
        }

        .sup-modal .modal-content {
            display: flex;
            flex-direction: column;
            max-height: calc(100vh - 2.5rem);
            border-radius: 22px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            box-shadow: 0 25px 60px -15px rgba(15, 23, 42, 0.25);
        }

        .sup-modal .modal-content > form {
            display: flex;
            flex-direction: column;
            flex: 1 1 auto;
            min-height: 0;
            max-height: 100%;
            overflow: hidden;
        }

        .sup-modal .modal-header {
            flex-shrink: 0;
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 100%);
            color: #ffffff;
            padding: 1.25rem 1.5rem;
            border-bottom: none;
        }

        .sup-modal .modal-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto !important;
            -webkit-overflow-scrolling: touch;
            padding: 1.5rem;
            background: #f8fafc;
        }

        .sup-modal .modal-footer {
            flex-shrink: 0;
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            padding: 1rem 1.5rem;
            gap: 10px;
        }

        /* Internal 3-Pill Step/Tab Switcher inside #supervisorModal */
        .sup-modal-tabs-bar {
            flex-shrink: 0;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 10px 1.5rem;
            display: flex;
            flex-wrap: nowrap;
            gap: 8px;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .sup-modal-tabs-bar::-webkit-scrollbar { display: none; }

        .sup-modal-tab-btn {
            border: 1.5px solid #e2e8f0;
            background: #f8fafc;
            color: #475569;
            border-radius: 12px;
            padding: 8px 14px;
            font-weight: 700;
            font-size: 0.84rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .sup-modal-tab-btn:hover {
            border-color: #0d9488;
            color: #0d9488;
            background: #f0fdfa;
        }

        .sup-modal-tab-btn.active {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 100%);
            border-color: transparent;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(13, 148, 136, 0.24);
        }

        .sup-tab-pill-badge {
            background: rgba(15, 23, 42, 0.08);
            color: inherit;
            border-radius: 999px;
            padding: 2px 8px;
            font-size: 0.72rem;
            font-weight: 800;
        }

        .sup-modal-tab-btn.active .sup-tab-pill-badge {
            background: rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }

        .modal-section-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 18px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }

        .modal-section-card .form-control,
        .modal-section-card .form-select {
            border-radius: 10px;
            border-color: #cbd5e1;
            font-size: 0.88rem;
        }

        .modal-section-card .form-control:focus,
        .modal-section-card .form-select:focus {
            border-color: #0d9488;
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.14);
        }

        /* Executive Custom Data Scope Checkbox Pickers */
        .scope-info-strip {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: linear-gradient(135deg, #f0fdfa 0%, #ecfdf5 100%);
            border: 1px solid #99f6e4;
            border-radius: 12px;
            padding: 10px 14px;
            color: #134e4a;
            font-size: 0.82rem;
            line-height: 1.6;
            margin-bottom: 14px;
        }

        .scope-picker-card {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 100%;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .scope-picker-card:focus-within {
            border-color: #0d9488;
            box-shadow: 0 4px 16px rgba(13, 148, 136, 0.08);
        }

        .scope-picker-header {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 11px 13px;
        }

        .scope-picker-title {
            font-weight: 800;
            font-size: 0.84rem;
            color: #1a4d2e;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .scope-count-badge {
            font-size: 0.72rem;
            font-weight: 800;
            padding: 2px 9px;
            border-radius: 999px;
            background: #e2e8f0;
            color: #475569;
            white-space: nowrap;
            transition: all 0.2s ease;
        }

        .scope-count-badge.has-selection {
            background: #0d9488;
            color: #ffffff;
        }

        .scope-picker-helper {
            font-size: 0.73rem;
            color: #64748b;
            line-height: 1.45;
            margin-top: 4px;
        }

        .scope-picker-toolbar {
            padding: 8px 10px;
            background: #ffffff;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .scope-picker-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.74rem;
        }

        .scope-action-link {
            background: transparent;
            border: none;
            padding: 0;
            font-weight: 700;
            font-size: 0.74rem;
            cursor: pointer;
            transition: opacity 0.15s ease;
        }

        .scope-action-link:hover {
            opacity: 0.8;
            text-decoration: underline;
        }

        .scope-picker-list {
            max-height: 210px;
            overflow-y: auto;
            padding: 6px;
            flex: 1 1 auto;
        }

        .scope-picker-list::-webkit-scrollbar {
            width: 5px;
        }

        .scope-picker-list::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px;
        }

        .scope-check-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 7px 9px;
            border-radius: 10px;
            cursor: pointer;
            margin-bottom: 3px;
            border: 1px solid transparent;
            transition: background 0.15s ease, border-color 0.15s ease;
            user-select: none;
        }

        .scope-check-item:hover {
            background: #f8fafc;
        }

        .scope-check-item.is-checked {
            background: #f0fdfa;
            border-color: #99f6e4;
        }

        .scope-check-item .form-check-input {
            margin: 0;
            flex-shrink: 0;
            cursor: pointer;
            border-color: #94a3b8;
        }

        .scope-check-item .form-check-input:checked {
            background-color: #0d9488;
            border-color: #0d9488;
        }

        .scope-check-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: #1e293b;
            flex: 1 1 auto;
            line-height: 1.35;
        }

        .scope-check-meta {
            font-size: 0.68rem;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 6px;
            background: #f1f5f9;
            color: #64748b;
            flex-shrink: 0;
        }

        .scope-empty-state {
            padding: 20px 12px;
            text-align: center;
            color: #64748b;
            font-size: 0.78rem;
            line-height: 1.55;
        }

        /* Role Cards, Scope Cards, Onboarding Cards & Sensitive Chips */
        .role-select-card {
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 11px 13px;
            background: #ffffff;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            height: 100%;
        }

        .role-select-card:hover {
            border-color: #0d9488;
            background: #f8fafc;
        }

        .role-select-card.is-selected {
            border-color: #0d9488;
            background: #f0fdfa;
            box-shadow: 0 4px 12px rgba(13, 148, 136, 0.14);
        }

        .role-select-card.is-recommended {
            border-color: rgba(13, 148, 136, 0.45);
        }

        .scope-radio-card,
        .onboarding-option {
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 12px 14px;
            background: #ffffff;
            cursor: pointer;
            transition: all 0.2s ease;
            display: block;
            height: 100%;
        }

        .scope-radio-card:hover,
        .onboarding-option:hover {
            border-color: #0d9488;
        }

        .scope-radio-input:checked + .scope-radio-card,
        .onboarding-radio:checked + .onboarding-option {
            border-color: #0d9488;
            background: #f0fdfa;
            box-shadow: 0 4px 12px rgba(13, 148, 136, 0.14);
        }

        .sensitive-chip-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            border-radius: 999px;
            padding: 7px 14px;
            font-size: 0.82rem;
            font-weight: 700;
            color: #475569;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .sensitive-chip-label:hover {
            border-color: #d4a753;
        }

        .sensitive-chip-input:checked + .sensitive-chip-label {
            border-color: #d4a753;
            background: #fdf5e6;
            color: #92400e;
            box-shadow: 0 3px 10px rgba(212, 167, 83, 0.18);
        }

        /* ============================================================
           CREATIVE 3-STATE MULTI-SELECT OVERRIDES MATRIX
           ============================================================ */
        .ov-toolbar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 14px 16px;
            margin-bottom: 14px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        }

        .ov-filter-pill {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #475569;
            border-radius: 999px;
            padding: 6px 14px;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            transition: all 0.18s ease;
        }

        .ov-filter-pill.active {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 100%);
            border-color: transparent;
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(13, 148, 136, 0.2);
        }

        .ov-counter-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 800;
            white-space: nowrap;
        }

        .ov-counter-allow { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
        .ov-counter-deny { background: #fff1f2; color: #e11d48; border: 1px solid #fecdd3; }

        .ov-module-card {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 16px;
            overflow: hidden;
            height: 100%;
            display: flex;
            flex-direction: column;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .ov-module-card.has-overrides {
            border-color: rgba(13, 148, 136, 0.45);
            box-shadow: 0 6px 18px rgba(13, 148, 136, 0.08);
        }

        .ov-module-head {
            padding: 12px 14px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .ov-module-icon {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            background: #f0fdfa;
            color: #0d9488;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        .ov-bulk-group {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            flex-wrap: wrap;
        }

        .ov-bulk-btn {
            border-radius: 8px;
            padding: 4px 8px;
            font-size: 0.72rem;
            font-weight: 700;
            border: 1px solid transparent;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.16s ease;
        }

        .ov-bulk-allow { background: #ecfdf5; color: #059669; border-color: #a7f3d0; }
        .ov-bulk-allow:hover { background: #059669; color: #ffffff; }

        .ov-bulk-deny { background: #fff1f2; color: #e11d48; border-color: #fecdd3; }
        .ov-bulk-deny:hover { background: #e11d48; color: #ffffff; }

        .ov-bulk-reset { background: #f1f5f9; color: #475569; border-color: #cbd5e1; }
        .ov-bulk-reset:hover { background: #475569; color: #ffffff; }

        .ov-module-body {
            padding: 12px 14px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex: 1 1 auto;
        }

        .ov-action-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 10px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            transition: all 0.18s ease;
        }

        .ov-action-row.state-allow {
            background: #ecfdf5;
            border-color: #6ee7b7;
        }

        .ov-action-row.state-deny {
            background: #fff1f2;
            border-color: #fda4af;
        }

        .ov-action-label {
            font-size: 0.82rem;
            font-weight: 700;
            color: #1e293b;
        }

        .ov-action-row.state-allow .ov-action-label { color: #065f46; }
        .ov-action-row.state-deny .ov-action-label { color: #9f1239; }

        .ov-tri-segment {
            display: inline-flex;
            background: #f1f5f9;
            padding: 3px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            gap: 2px;
            flex-shrink: 0;
        }

        .ov-tri-btn {
            border: none;
            background: transparent;
            color: #64748b;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 4px 9px;
            border-radius: 7px;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.16s ease;
        }

        .ov-tri-btn:hover {
            color: #0f172a;
        }

        .ov-tri-btn.is-active-inherited {
            background: #ffffff;
            color: #334155;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.1);
        }

        .ov-tri-btn.is-active-allow {
            background: #059669;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(5, 150, 105, 0.3);
        }

        .ov-tri-btn.is-active-deny {
            background: #e11d48;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(225, 29, 72, 0.3);
        }

        /* Inline Live Draft Preview Drawer inside Supervisor Modal */
        .draft-preview-drawer {
            background: linear-gradient(135deg, #f0fdfa 0%, #eef2ff 100%);
            border: 1.5px solid #99f6e4;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 16px;
        }

        /* Role Permissions Matrix Card */
        .matrix-module-card {
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 14px;
            background: #ffffff;
            height: 100%;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .matrix-module-card:hover {
            border-color: #5eead4;
            box-shadow: 0 6px 16px rgba(13, 148, 136, 0.08);
        }

        .perm-pill-check {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 999px;
            padding: 5px 11px;
            font-size: 0.78rem;
            font-weight: 700;
            color: #334155;
            cursor: pointer;
            transition: all 0.16s ease;
        }

        .perm-pill-check:has(input:checked) {
            background: #ecfdf5;
            border-color: #6ee7b7;
            color: #065f46;
        }

        /* Responsive Refinements */
        @media (max-width: 767.98px) {
            .sup-page {
                padding: 14px 12px 36px;
            }

            .sup-hero {
                padding: 18px 16px;
                border-radius: 18px;
            }

            .sup-modal .modal-dialog {
                margin: 0.65rem;
                max-height: calc(100vh - 1.3rem);
            }

            .sup-modal .modal-content {
                max-height: calc(100vh - 1.3rem);
                border-radius: 18px;
            }

            .sup-modal .modal-header,
            .sup-modal .modal-body,
            .sup-modal .modal-footer,
            .sup-modal-tabs-bar {
                padding-left: 1rem;
                padding-right: 1rem;
            }

            .ov-action-row {
                flex-direction: column;
                align-items: flex-start;
            }

            .ov-tri-segment {
                width: 100%;
                justify-content: space-between;
            }

            .ov-tri-btn {
                flex: 1 1 0;
                text-align: center;
            }
        }
    </style>
@endsection

@section('content')
    <div class="sup-page">
        {{-- Executive Hero Header --}}
        <div class="sup-hero">
            <div class="row align-items-center g-3 position-relative" style="z-index: 1;">
                <div class="col-lg-7">
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-2"
                        style="background: rgba(255,255,255,0.14); font-size: 0.78rem; font-weight: 700;">
                        <i class="fa-solid fa-shield-halved" style="color: #fde68a;"></i>
                        <span>مركز التحكم الإداري والحوكمة — ورتّل</span>
                    </div>
                    <h3 class="fw-bold mb-1 text-white">إدارة المشرفين والصلاحيات</h3>
                    <p class="mb-0 small opacity-75">
                        نظّم فريقك داخل أقسام واضحة، أنشئ قوالب أدوار قابلة للتكرار، وفعّل حسابات المشرفين مع تحكم فوري بالصلاحيات.
                    </p>
                </div>
                <div class="col-lg-5 d-flex flex-wrap gap-2 justify-content-lg-end">
                    @canPerm('supervisors', 'view_audit')
                        <a href="{{ route('admin.audit-logs.index') }}"
                            class="btn btn-sm d-inline-flex align-items-center gap-2 rounded-3 px-3 py-2 fw-bold text-white text-decoration-none"
                            style="background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.3);">
                            <i class="fa-solid fa-clipboard-list"></i>
                            <span>سجل التدقيق</span>
                        </a>
                    @endcanPerm
                    <a href="{{ route('admin.supervisors.guide-pdf') }}" class="btn-wartil-gold">
                        <i class="fa-solid fa-file-pdf"></i>
                        <span>تحميل دليل الاستخدام (PDF)</span>
                    </a>
                    @if ($canCreate)
                        <button type="button" class="btn-wartil-hero-cta" id="openCreateSupervisorHeroBtn">
                            <i class="fa-solid fa-user-plus"></i>
                            <span>إضافة مشرف جديد</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
                <i class="fa-solid fa-circle-check ms-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
                <i class="fa-solid fa-triangle-exclamation ms-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
                <strong>يرجى مراجعة الأخطاء التالية:</strong>
                <ul class="mb-0 mt-1 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- One-Time Copyable Activation URL Banner (Supports both Initial Flash & Live AJAX Resend) --}}
        <div class="invite-copy-banner {{ session('invitation_url') ? '' : 'd-none' }}" id="ajaxInviteBannerContainer">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div class="fw-bold" style="color: #1a4d2e;">
                    <i class="fa-solid fa-link ms-1 text-success"></i>
                    رابط التفعيل الآمن للمشرف (<span id="ajaxInviteSupName">{{ session('invitation_name') ?? 'مشرف جديد' }}</span>) — صالح لمدة 48 ساعة
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ session('invitation_url') ? 'https://wa.me/?text=' . rawurlencode('مرحباً، يمكنك تفعيل حساب المشرف الخاص بك في منصة ورتّل عبر الرابط التالي: ' . session('invitation_url')) : '#' }}"
                        target="_blank" rel="noopener noreferrer" class="btn-soft btn-soft-emerald" id="ajaxInviteWhatsappLink">
                        <i class="fa-brands fa-whatsapp"></i>
                        <span>إرسال عبر واتساب</span>
                    </a>
                    <button type="button" class="btn-close btn-sm" id="dismissInviteBannerBtn" aria-label="إغلاق"></button>
                </div>
            </div>
            <div class="d-flex flex-wrap flex-sm-nowrap gap-2">
                <input type="text" id="generatedInviteUrl" class="form-control form-control-sm bg-white rounded-3"
                    value="{{ session('invitation_url') ?? '' }}" readonly dir="ltr">
                <button type="button" class="btn-wartil-primary btn-sm-exec" id="copyInviteBtn">
                    <i class="fa-regular fa-copy"></i>
                    <span>نسخ رابط التفعيل</span>
                </button>
            </div>
        </div>

        {{-- Top 4 Executive KPI Cards --}}
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6">
                <div class="kpi-card">
                    <div>
                        <span class="text-muted small fw-semibold d-block mb-1">إجمالي المشرفين</span>
                        <h3 class="fw-bold mb-0 kpi-value" style="color: #1a4d2e;" data-kpi="total_supervisors">{{ number_format($totalSupervisors) }}</h3>
                    </div>
                    <span class="kpi-icon kpi-teal"><i class="fa-solid fa-user-shield"></i></span>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="kpi-card">
                    <div>
                        <span class="text-muted small fw-semibold d-block mb-1">المشرفون النشطون</span>
                        <h3 class="fw-bold mb-0 kpi-value text-success" data-kpi="active_supervisors">{{ number_format($activeSupervisors) }}</h3>
                    </div>
                    <span class="kpi-icon kpi-green"><i class="fa-solid fa-user-check"></i></span>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="kpi-card">
                    <div>
                        <span class="text-muted small fw-semibold d-block mb-1">بانتظار التفعيل</span>
                        <h3 class="fw-bold mb-0 kpi-value" style="color: #b45309;" data-kpi="invited_supervisors">{{ number_format($invitedSupervisors) }}</h3>
                    </div>
                    <span class="kpi-icon kpi-amber"><i class="fa-solid fa-envelope-open-text"></i></span>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="kpi-card">
                    <div>
                        <span class="text-muted small fw-semibold d-block mb-1">الأقسام والأدوار النشطة</span>
                        <h4 class="fw-bold mb-0 kpi-value text-dark">
                            <span data-kpi="active_departments">{{ number_format($activeDepartmentsCount) }}</span> <small class="fs-6 text-muted">قسم</small>
                            <span class="text-muted mx-1">•</span>
                            <span data-kpi="active_roles">{{ number_format($activeRolesCount) }}</span> <small class="fs-6 text-muted">دور</small>
                        </h4>
                    </div>
                    <span class="kpi-icon kpi-slate"><i class="fa-solid fa-sitemap"></i></span>
                </div>
            </div>
        </div>

        {{-- 3-Tab Segmented Pill Navigation --}}
        <div class="sup-tabs-bar">
            <a href="{{ route('admin.supervisors.index', ['tab' => 'supervisors']) }}"
                class="sup-tab-link {{ $activeTab === 'supervisors' ? 'active' : '' }}">
                <i class="fa-solid fa-users-gear"></i>
                <span>المشرفون</span>
                <span class="badge bg-light text-dark rounded-pill" data-kpi="total_supervisors">{{ $totalSupervisors }}</span>
            </a>

            <a href="{{ route('admin.supervisors.index', ['tab' => 'departments']) }}"
                class="sup-tab-link {{ $activeTab === 'departments' ? 'active' : '' }}">
                <i class="fa-solid fa-building-user"></i>
                <span>الأقسام والفرق</span>
                <span class="badge bg-light text-dark rounded-pill">{{ $departments->count() }}</span>
            </a>

            <a href="{{ route('admin.supervisors.index', ['tab' => 'roles']) }}"
                class="sup-tab-link {{ $activeTab === 'roles' ? 'active' : '' }}">
                <i class="fa-solid fa-key"></i>
                <span>قوالب الأدوار والصلاحيات</span>
                <span class="badge bg-light text-dark rounded-pill">{{ $roles->count() }}</span>
            </a>
        </div>

        {{-- ============================================================
             TAB 1: SUPERVISORS
             ============================================================ --}}
        @if ($activeTab === 'supervisors')
            <div class="guidance-strip">
                <button type="button" class="guidance-toggle-btn" data-bs-toggle="collapse" data-bs-target="#guideSupervisors">
                    <span><i class="fa-solid fa-circle-info text-success ms-2"></i> كيف يعمل قسم المشرفين؟</span>
                    <i class="fa-solid fa-chevron-down small text-muted"></i>
                </button>
                <div class="collapse show mt-2 small text-muted" id="guideSupervisors">
                    أضف أي عدد من المشرفين عبر <strong>رابط تفعيل آمن (48 ساعة)</strong> أو <strong>تفعيل فوري بكلمة مرور</strong>، وأسند لهم دوراً أو أكثر مع إمكانية تخصيص الاستثناءات الفردية (موروث / سماح / منع صريح) ومعاينة الصلاحيات الفعلية قبل الحفظ.
                </div>
            </div>

            <div class="filter-toolbar">
                <form method="GET" action="{{ route('admin.supervisors.index') }}" class="row g-2 align-items-end">
                    <input type="hidden" name="tab" value="supervisors">

                    <div class="col-lg-3 col-md-6">
                        <label class="form-label small fw-bold text-muted mb-1">بحث</label>
                        <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm"
                            placeholder="الاسم أو البريد أو الهاتف...">
                    </div>

                    <div class="col-lg-2 col-md-6">
                        <label class="form-label small fw-bold text-muted mb-1">القسم</label>
                        <select name="department_id" class="form-select form-select-sm">
                            <option value="">كل الأقسام</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}" {{ (string) $departmentId === (string) $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1">الدور</label>
                        <select name="role_id" class="form-select form-select-sm">
                            <option value="">كل الأدوار</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" {{ (string) $roleId === (string) $role->id ? 'selected' : '' }}>
                                    {{ $role->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1">الحالة</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="all" {{ $status === 'all' ? 'selected' : '' }}>جميع الحالات</option>
                            @foreach ($statuses as $sKey => $sLabel)
                                <option value="{{ $sKey }}" {{ $status === $sKey ? 'selected' : '' }}>
                                    {{ $sLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-1 col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1">العدد</label>
                        <select name="per_page" class="form-select form-select-sm">
                            @foreach ([10, 15, 25, 50] as $size)
                                <option value="{{ $size }}" {{ $perPage === $size ? 'selected' : '' }}>{{ $size }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-12 d-flex gap-2 justify-content-lg-end">
                        <button type="submit" class="btn-soft btn-soft-teal flex-grow-1">
                            <i class="fa-solid fa-filter"></i>
                            <span>تصفية</span>
                        </button>
                        @if ($search !== '' || $departmentId || $roleId || $status !== 'all')
                            <a href="{{ route('admin.supervisors.index', ['tab' => 'supervisors']) }}"
                                class="btn-action-icon action-archive" title="مسح الفلاتر">
                                <i class="fa-solid fa-rotate-right"></i>
                            </a>
                        @endif
                        @if ($canCreate)
                            <button type="button" class="btn-wartil-primary btn-sm-exec flex-grow-1" id="openCreateSupervisorBtn">
                                <i class="fa-solid fa-user-plus"></i>
                                <span>إضافة</span>
                            </button>
                        @endif
                    </div>
                </form>
            </div>

            <div class="exec-card">
                {{-- Desktop Table --}}
                <div class="d-none d-lg-block table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3 py-3 small fw-bold text-muted">المشرف</th>
                                <th class="py-3 small fw-bold text-muted">القسم</th>
                                <th class="py-3 small fw-bold text-muted">الأدوار المسندة</th>
                                <th class="py-3 small fw-bold text-muted">المدير المباشر</th>
                                <th class="py-3 small fw-bold text-muted">الحالة</th>
                                <th class="py-3 small fw-bold text-muted">آخر دخول</th>
                                <th class="text-center py-3 small fw-bold text-muted">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody id="supervisorsDesktopTbody">
                            @forelse ($supervisors as $sup)
                                @php
                                    $supName = $sup->user?->name ?? 'مشرف';
                                    $parts = preg_split('/\s+/u', trim($supName), -1, PREG_SPLIT_NO_EMPTY);
                                    $initials = count($parts) >= 2
                                        ? mb_substr($parts[0], 0, 1, 'UTF-8') . mb_substr($parts[1], 0, 1, 'UTF-8')
                                        : mb_substr($supName, 0, 2, 'UTF-8');
                                    $isSelfSup = (int) $sup->user_id === (int) auth()->id();
                                    $canDeleteSup = (bool) ($sup->can_delete ?? false);
                                    $deleteBlockReason = $sup->delete_block_reason ?? 'لا يمكن الحذف لوجود نشاط سابق — استخدم الأرشفة';
                                @endphp
                                <tr data-supervisor-row="{{ $sup->id }}">
                                    <td class="ps-3">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="sup-avatar-badge">{{ $initials }}</span>
                                            <div>
                                                <div class="fw-bold text-dark">{{ $supName }}</div>
                                                <div class="small text-muted" dir="ltr" style="text-align: right;">{{ $sup->user?->email }}</div>
                                                @if ($sup->phone)
                                                    <div class="small text-muted" dir="ltr" style="text-align: right;">{{ $sup->phone }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-semibold small text-dark">{{ $sup->department?->name ?? 'غير محدد' }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            @forelse ($sup->roles as $role)
                                                <span class="role-chip">{{ $role->name }}</span>
                                            @empty
                                                <span class="text-muted small">بدون دور</span>
                                            @endforelse
                                            @if ($sup->permissionOverrides->count() > 0)
                                                <span class="badge bg-warning-subtle text-dark rounded-pill" style="font-size: 0.7rem;">
                                                    {{ $sup->permissionOverrides->count() }} استثناء
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="small text-muted">{{ $sup->manager?->name ?? '—' }}</td>
                                    <td>
                                        <span class="status-pill status-{{ $sup->status }}" data-sup-status-badge="{{ $sup->id }}">
                                            {{ $statuses[$sup->status] ?? $sup->status }}
                                        </span>
                                    </td>
                                    <td class="small text-muted">
                                        {{ $sup->last_login_at ? $sup->last_login_at->diffForHumans() : 'لم يسجل دخولاً بعد' }}
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-2 flex-wrap justify-content-center align-items-center"
                                            data-sup-desktop-actions="{{ $sup->id }}">
                                            <button type="button" class="btn-action-icon action-preview btn-preview-sup"
                                                data-supervisor-id="{{ $sup->id }}"
                                                data-supervisor-name="{{ $supName }}"
                                                title="معاينة الصلاحيات الفعلية">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>

                                            @if ($canEdit && ! $isSelfSup)
                                                <button type="button" class="btn-action-icon action-edit btn-edit-sup"
                                                    data-supervisor-id="{{ $sup->id }}" title="تعديل البيانات والصلاحيات">
                                                    <i class="fa-solid fa-pen"></i>
                                                </button>
                                            @endif

                                            @if ($sup->status === 'invited' && ($canCreate || $canEdit))
                                                <form method="POST" action="{{ route('admin.supervisors.resend_invite', $sup) }}"
                                                    class="d-inline js-sup-ajax-action"
                                                    data-action-type="resend_invite"
                                                    data-supervisor-id="{{ $sup->id }}"
                                                    data-supervisor-name="{{ $supName }}">
                                                    @csrf
                                                    <button type="submit" class="btn-action-icon action-invite" title="إعادة إرسال رابط التفعيل">
                                                        <i class="fa-solid fa-paper-plane"></i>
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($canSuspend && ! $isSelfSup)
                                                @if ($sup->status === 'active')
                                                    <form method="POST" action="{{ route('admin.supervisors.status', $sup) }}"
                                                        class="d-inline js-sup-ajax-action"
                                                        data-action-type="suspend"
                                                        data-supervisor-id="{{ $sup->id }}"
                                                        data-supervisor-name="{{ $supName }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="suspended">
                                                        <button type="submit" class="btn-action-icon action-suspend" title="إيقاف الحساب فوراً">
                                                            <i class="fa-solid fa-ban"></i>
                                                        </button>
                                                    </form>
                                                @elseif (in_array($sup->status, ['suspended', 'archived'], true))
                                                    <form method="POST" action="{{ route('admin.supervisors.status', $sup) }}"
                                                        class="d-inline js-sup-ajax-action"
                                                        data-action-type="activate"
                                                        data-supervisor-id="{{ $sup->id }}"
                                                        data-supervisor-name="{{ $supName }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="active">
                                                        <button type="submit" class="btn-action-icon action-activate" title="تنشيط الحساب">
                                                            <i class="fa-solid fa-circle-check"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif

                                            @if ($canArchive && $sup->status !== 'archived' && ! $isSelfSup)
                                                <form method="POST" action="{{ route('admin.supervisors.status', $sup) }}"
                                                    class="d-inline js-sup-ajax-action"
                                                    data-action-type="archive"
                                                    data-supervisor-id="{{ $sup->id }}"
                                                    data-supervisor-name="{{ $supName }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="archived">
                                                    <button type="submit" class="btn-action-icon action-archive" title="أرشفة الحساب">
                                                        <i class="fa-solid fa-box-archive"></i>
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($canArchive && ! $isSelfSup)
                                                @if ($canDeleteSup)
                                                    <form method="POST" action="{{ route('admin.supervisors.destroy', $sup) }}"
                                                        class="d-inline js-sup-ajax-action"
                                                        data-action-type="delete"
                                                        data-supervisor-id="{{ $sup->id }}"
                                                        data-supervisor-name="{{ $supName }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn-action-icon action-delete btn-soft-danger"
                                                            title="حذف نهائي (مشرف جديد بدون نشاط)">
                                                            <i class="fa-solid fa-trash-alt"></i>
                                                        </button>
                                                    </form>
                                                @else
                                                    <button type="button" class="btn-action-icon action-locked" disabled
                                                        title="{{ $deleteBlockReason }}"
                                                        aria-label="لا يمكن الحذف النهائي">
                                                        <i class="fa-solid fa-trash-alt"></i>
                                                    </button>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr data-empty-supervisors-row="1">
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-user-shield fs-2 d-block mb-2 opacity-25"></i>
                                        لا يوجد مشرفون مطابقون لمعايير البحث الحالية.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Stacked Cards --}}
                <div class="d-block d-lg-none p-3" id="supervisorsMobileList">
                    @forelse ($supervisors as $sup)
                        @php
                            $supName = $sup->user?->name ?? 'مشرف';
                            $parts = preg_split('/\s+/u', trim($supName), -1, PREG_SPLIT_NO_EMPTY);
                            $initials = count($parts) >= 2
                                ? mb_substr($parts[0], 0, 1, 'UTF-8') . mb_substr($parts[1], 0, 1, 'UTF-8')
                                : mb_substr($supName, 0, 2, 'UTF-8');
                            $isSelfSup = (int) $sup->user_id === (int) auth()->id();
                            $canDeleteSup = (bool) ($sup->can_delete ?? false);
                            $deleteBlockReason = $sup->delete_block_reason ?? 'لا يمكن الحذف لوجود نشاط سابق — استخدم الأرشفة';
                        @endphp
                        <div class="border rounded-4 p-3 mb-3 bg-white shadow-sm" data-supervisor-card="{{ $sup->id }}">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="sup-avatar-badge">{{ $initials }}</span>
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark text-truncate">{{ $supName }}</div>
                                        <div class="small text-muted text-truncate" dir="ltr" style="text-align: right;">{{ $sup->user?->email }}</div>
                                    </div>
                                </div>
                                <span class="status-pill status-{{ $sup->status }}" data-sup-status-badge="{{ $sup->id }}">{{ $statuses[$sup->status] ?? $sup->status }}</span>
                            </div>

                            <div class="small text-muted mb-2">
                                <strong>القسم:</strong> {{ $sup->department?->name ?? 'غير محدد' }}
                                @if ($sup->manager)
                                    • <strong>المدير:</strong> {{ $sup->manager->name }}
                                @endif
                            </div>

                            <div class="d-flex flex-wrap gap-1 mb-3">
                                @forelse ($sup->roles as $role)
                                    <span class="role-chip">{{ $role->name }}</span>
                                @empty
                                    <span class="small text-muted">بدون دور</span>
                                @endforelse
                            </div>

                            <div class="d-flex flex-wrap gap-2 pt-2 border-top" data-sup-mobile-actions="{{ $sup->id }}">
                                <button type="button" class="btn-soft btn-soft-indigo btn-preview-sup flex-fill"
                                    data-supervisor-id="{{ $sup->id }}" data-supervisor-name="{{ $supName }}">
                                    <i class="fa-solid fa-eye"></i>
                                    <span>الصلاحيات</span>
                                </button>
                                @if ($canEdit && ! $isSelfSup)
                                    <button type="button" class="btn-soft btn-soft-teal btn-edit-sup flex-fill"
                                        data-supervisor-id="{{ $sup->id }}">
                                        <i class="fa-solid fa-pen"></i>
                                        <span>تعديل</span>
                                    </button>
                                @endif
                                @if ($sup->status === 'invited' && ($canCreate || $canEdit))
                                    <form method="POST" action="{{ route('admin.supervisors.resend_invite', $sup) }}"
                                        class="flex-fill js-sup-ajax-action"
                                        data-action-type="resend_invite"
                                        data-supervisor-id="{{ $sup->id }}"
                                        data-supervisor-name="{{ $supName }}">
                                        @csrf
                                        <button type="submit" class="btn-soft btn-soft-amber w-100">
                                            <i class="fa-solid fa-paper-plane"></i>
                                            <span>إعادة الدعوة</span>
                                        </button>
                                    </form>
                                @endif
                                @if ($canSuspend && ! $isSelfSup)
                                    @if ($sup->status === 'active')
                                        <form method="POST" action="{{ route('admin.supervisors.status', $sup) }}"
                                            class="flex-fill js-sup-ajax-action"
                                            data-action-type="suspend"
                                            data-supervisor-id="{{ $sup->id }}"
                                            data-supervisor-name="{{ $supName }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="suspended">
                                            <button type="submit" class="btn-soft btn-soft-rose w-100">
                                                <i class="fa-solid fa-ban"></i>
                                                <span>إيقاف</span>
                                            </button>
                                        </form>
                                    @elseif (in_array($sup->status, ['suspended', 'archived'], true))
                                        <form method="POST" action="{{ route('admin.supervisors.status', $sup) }}"
                                            class="flex-fill js-sup-ajax-action"
                                            data-action-type="activate"
                                            data-supervisor-id="{{ $sup->id }}"
                                            data-supervisor-name="{{ $supName }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="active">
                                            <button type="submit" class="btn-soft btn-soft-emerald w-100">
                                                <i class="fa-solid fa-circle-check"></i>
                                                <span>تنشيط</span>
                                            </button>
                                        </form>
                                    @endif
                                @endif
                                @if ($canArchive && $sup->status !== 'archived' && ! $isSelfSup)
                                    <form method="POST" action="{{ route('admin.supervisors.status', $sup) }}"
                                        class="flex-fill js-sup-ajax-action"
                                        data-action-type="archive"
                                        data-supervisor-id="{{ $sup->id }}"
                                        data-supervisor-name="{{ $supName }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="archived">
                                        <button type="submit" class="btn-soft btn-soft-slate w-100">
                                            <i class="fa-solid fa-box-archive"></i>
                                            <span>أرشفة</span>
                                        </button>
                                    </form>
                                @endif
                                @if ($canArchive && ! $isSelfSup)
                                    @if ($canDeleteSup)
                                        <form method="POST" action="{{ route('admin.supervisors.destroy', $sup) }}"
                                            class="flex-fill js-sup-ajax-action"
                                            data-action-type="delete"
                                            data-supervisor-id="{{ $sup->id }}"
                                            data-supervisor-name="{{ $supName }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-soft btn-soft-rose w-100"
                                                title="حذف نهائي (مشرف جديد بدون نشاط)">
                                                <i class="fa-solid fa-trash-alt"></i>
                                                <span>حذف نهائي</span>
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" class="btn-action-icon action-locked" disabled
                                            title="{{ $deleteBlockReason }}"
                                            aria-label="لا يمكن الحذف النهائي">
                                            <i class="fa-solid fa-trash-alt"></i>
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted" data-empty-supervisors-card="1">لا يوجد مشرفون حالياً.</div>
                    @endforelse
                </div>

                @if ($supervisors->hasPages())
                    <div class="p-3 border-top bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span class="small text-muted">عرض {{ $supervisors->firstItem() }} - {{ $supervisors->lastItem() }} من {{ $supervisors->total() }}</span>
                        <div>{{ $supervisors->links('pagination::bootstrap-5') }}</div>
                    </div>
                @endif
            </div>
        @endif

        {{-- ============================================================
             TAB 2: DEPARTMENTS (SAFE PERMANENT DELETE + ARCHIVE)
             ============================================================ --}}
        @if ($activeTab === 'departments')
            <div class="guidance-strip">
                <button type="button" class="guidance-toggle-btn" data-bs-toggle="collapse" data-bs-target="#guideDepartments">
                    <span><i class="fa-solid fa-circle-info text-success ms-2"></i> كيف تعمل الأقسام والفرق؟</span>
                    <i class="fa-solid fa-chevron-down small text-muted"></i>
                </button>
                <div class="collapse show mt-2 small text-muted" id="guideDepartments">
                    <strong>القسم</strong> هو تنظيم إداري لتجميع المشرفين وتعيين مدير مباشر لكل فريق (ولا يمنح صلاحيات بمفرده). يمكنك <strong>أرشفة</strong> أي قسم للحفاظ على السجلات، بينما يُتاح <strong>الحذف النهائي</strong> فقط للأقسام الفارغة غير المرتبطة بأي مشرف أو قالب دور.
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-0" style="color: #1a4d2e;">الأقسام والفرق الإشرافية</h5>
                    <p class="small text-muted mb-0">تنظيم المشرفين ضمن أقسام واضحة مع تعيين مدير لكل قسم</p>
                </div>
                @if ($canManageDepartments)
                    <button type="button" class="btn-wartil-primary" id="openCreateDepartmentBtn">
                        <i class="fa-solid fa-plus"></i>
                        <span>إضافة قسم جديد</span>
                    </button>
                @endif
            </div>

            <div class="row g-3">
                @forelse ($departments as $dept)
                    @php
                        $deptLocked = $dept->supervisors_count > 0 || $dept->roles_count > 0;
                    @endphp
                    <div class="col-lg-4 col-md-6">
                        <div class="exec-card p-3 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <h6 class="fw-bold mb-0 text-dark">{{ $dept->name }}</h6>
                                    <span class="status-pill status-{{ $dept->status }}">
                                        {{ $dept->status === 'active' ? 'نشط' : 'مؤرشف' }}
                                    </span>
                                </div>
                                <p class="small text-muted mb-3">{{ $dept->description ?: 'بدون وصف تفصيلي.' }}</p>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">
                                        <i class="fa-solid fa-users ms-1"></i> {{ $dept->supervisors_count }} مشرف
                                    </span>
                                    <span class="badge bg-info-subtle text-dark rounded-pill px-2 py-1">
                                        <i class="fa-solid fa-key ms-1"></i> {{ $dept->roles_count }} قالب دور
                                    </span>
                                </div>
                                <div class="small text-muted mb-3">
                                    <i class="fa-solid fa-user-tie text-success ms-1"></i>
                                    <strong>مدير القسم:</strong> {{ $dept->manager?->name ?? 'غير محدد' }}
                                </div>
                            </div>

                            @if ($canManageDepartments)
                                <div class="d-flex flex-wrap align-items-center gap-2 pt-3 border-top">
                                    <button type="button" class="btn-soft btn-soft-teal flex-fill btn-edit-dept"
                                        data-dept-id="{{ $dept->id }}">
                                        <i class="fa-solid fa-pen"></i>
                                        <span>تعديل</span>
                                    </button>
                                    <form method="POST" action="{{ route('admin.departments.status', $dept) }}" class="flex-fill">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-soft {{ $dept->status === 'active' ? 'btn-soft-slate' : 'btn-soft-emerald' }} w-100">
                                            <i class="fa-solid {{ $dept->status === 'active' ? 'fa-box-archive' : 'fa-rotate-left' }}"></i>
                                            <span>{{ $dept->status === 'active' ? 'أرشفة' : 'استعادة' }}</span>
                                        </button>
                                    </form>
                                    @if ($deptLocked)
                                        <button type="button" class="btn-action-icon action-locked" disabled
                                            title="لا يمكن الحذف لارتباط القسم بـ {{ $dept->supervisors_count }} مشرف و {{ $dept->roles_count }} قالب دور — استخدم الأرشفة">
                                            <i class="fa-solid fa-lock"></i>
                                        </button>
                                    @else
                                        <form method="POST" action="{{ route('admin.departments.destroy', $dept) }}"
                                            class="confirm-permanent-delete"
                                            data-delete-title="حذف القسم نهائياً؟"
                                            data-delete-text="سيتم حذف قسم «{{ $dept->name }}» نهائياً ولن يمكن التراجع عن هذا الإجراء.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-action-icon action-delete" title="حذف نهائي">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="exec-card p-5 text-center text-muted">
                            لا توجد أقسام مضافة بعد. ابدأ بإنشاء أول قسم إشرافي.
                        </div>
                    </div>
                @endforelse
            </div>
        @endif

        {{-- ============================================================
             TAB 3: ROLE TEMPLATES (SAFE PERMANENT DELETE + ARCHIVE)
             ============================================================ --}}
        @if ($activeTab === 'roles')
            <div class="guidance-strip">
                <button type="button" class="guidance-toggle-btn" data-bs-toggle="collapse" data-bs-target="#guideRoles">
                    <span><i class="fa-solid fa-circle-info text-success ms-2"></i> كيف تعمل قوالب الأدوار والصلاحيات؟</span>
                    <i class="fa-solid fa-chevron-down small text-muted"></i>
                </button>
                <div class="collapse show mt-2 small text-muted" id="guideRoles">
                    <strong>قالب الدور</strong> هو مجموعة صلاحيات جاهزة تُنشأ مرة واحدة وتُطبَّق على أي عدد من المشرفين (مثل «مراجع طلبات المعلمين»). يمكنك <strong>نسخ</strong> أي قالب أو <strong>أرشفته</strong>، ويتاح <strong>الحذف النهائي</strong> فقط للقوالب غير الأساسية غير المسندة لأي مشرف.
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-0" style="color: #1a4d2e;">قوالب الأدوار ومصفوفة الصلاحيات</h5>
                    <p class="small text-muted mb-0">أنشئ قوالب أدوار قابلة للتكرار وإسنادها لعدد غير محدود من المشرفين</p>
                </div>
                @if ($canManageRoles)
                    <button type="button" class="btn-wartil-primary" id="openCreateRoleBtn">
                        <i class="fa-solid fa-plus"></i>
                        <span>إنشاء قالب دور جديد</span>
                    </button>
                @endif
            </div>

            <div class="row g-3">
                @forelse ($roles as $role)
                    @php
                        $roleLocked = $role->is_system || $role->supervisors_count > 0;
                    @endphp
                    <div class="col-lg-6">
                        <div class="exec-card p-3 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <h6 class="fw-bold mb-1 text-dark">
                                            {{ $role->name }}
                                            @if ($role->is_system)
                                                <span class="badge bg-dark rounded-pill me-1" style="font-size: 0.68rem;">أساسي</span>
                                            @endif
                                        </h6>
                                        <span class="small text-muted">
                                            <i class="fa-solid fa-building-user text-success ms-1"></i>
                                            {{ $role->department?->name ?? 'قالب عام (جميع الأقسام)' }}
                                        </span>
                                    </div>
                                    <span class="status-pill status-{{ $role->status }}">
                                        {{ $role->status === 'active' ? 'نشط' : 'مؤرشف' }}
                                    </span>
                                </div>

                                @if ($role->description)
                                    <p class="small text-muted mb-2">{{ $role->description }}</p>
                                @endif

                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">
                                        <i class="fa-solid fa-shield-halved ms-1"></i> {{ $role->permissions_count }} صلاحية
                                    </span>
                                    <span class="badge bg-info-subtle text-dark rounded-pill px-2 py-1">
                                        <i class="fa-solid fa-layer-group ms-1"></i> النطاق: {{ $scopes[$role->default_scope] ?? $role->default_scope }}
                                    </span>
                                    <span class="badge bg-warning-subtle text-dark rounded-pill px-2 py-1">
                                        <i class="fa-solid fa-eye-slash ms-1"></i> {{ count($role->hidden_fields ?? []) }} حقل مخفي
                                    </span>
                                    <span class="badge bg-secondary-subtle text-dark rounded-pill px-2 py-1">
                                        <i class="fa-solid fa-users ms-1"></i> {{ $role->supervisors_count }} مشرف
                                    </span>
                                </div>
                            </div>

                            @if ($canManageRoles)
                                <div class="d-flex flex-wrap align-items-center gap-2 pt-3 border-top">
                                    <button type="button" class="btn-soft btn-soft-teal flex-fill btn-edit-role"
                                        data-role-id="{{ $role->id }}">
                                        <i class="fa-solid fa-pen"></i>
                                        <span>تعديل الصلاحيات</span>
                                    </button>
                                    <form method="POST" action="{{ route('admin.roles.duplicate', $role) }}" class="flex-fill">
                                        @csrf
                                        <button type="submit" class="btn-soft btn-soft-emerald w-100">
                                            <i class="fa-regular fa-copy"></i>
                                            <span>نسخ القالب</span>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.roles.status', $role) }}" class="flex-fill">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-soft {{ $role->status === 'active' ? 'btn-soft-slate' : 'btn-soft-emerald' }} w-100">
                                            <i class="fa-solid {{ $role->status === 'active' ? 'fa-box-archive' : 'fa-rotate-left' }}"></i>
                                            <span>{{ $role->status === 'active' ? 'أرشفة' : 'استعادة' }}</span>
                                        </button>
                                    </form>
                                    @if ($roleLocked)
                                        <button type="button" class="btn-action-icon action-locked" disabled
                                            title="{{ $role->is_system ? 'قالب دور أساسي في النظام لا يمكن حذفه' : 'لا يمكن الحذف لارتباط القالب بـ ' . $role->supervisors_count . ' مشرف — استخدم الأرشفة' }}">
                                            <i class="fa-solid fa-lock"></i>
                                        </button>
                                    @else
                                        <form method="POST" action="{{ route('admin.roles.destroy', $role) }}"
                                            class="confirm-permanent-delete"
                                            data-delete-title="حذف قالب الدور نهائياً؟"
                                            data-delete-text="سيتم حذف قالب «{{ $role->name }}» وصلاحياته نهائياً ولن يمكن التراجع.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-action-icon action-delete" title="حذف نهائي">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="exec-card p-5 text-center text-muted">
                            لا توجد قوالب أدوار حتى الآن. أنشئ أول قالب دور وحدد مصفوفة الصلاحيات.
                        </div>
                    </div>
                @endforelse
            </div>
        @endif
    </div>
@endsection

@section('modals')
    {{-- ============================================================
         MODAL 1: CREATE / EDIT SUPERVISOR (3-TAB EXECUTIVE WORKSPACE)
         ============================================================ --}}
    <div class="modal fade sup-modal" id="supervisorModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form id="supervisorForm" method="POST" action="{{ route('admin.supervisors.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="supFormMethod" value="POST">
                    <div id="selectedRolesHiddenInputs"></div>
                    <div id="overridesHiddenInputs"></div>

                    <div class="modal-header">
                        <div class="d-flex align-items-center gap-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                                style="width: 38px; height: 38px; background: rgba(255,255,255,0.16);">
                                <i class="fa-solid fa-user-shield"></i>
                            </span>
                            <div>
                                <h5 class="modal-title fw-bold mb-0" id="supervisorModalTitle">إضافة مشرف جديد</h5>
                                <div class="small opacity-75" id="supervisorModalSubtitle">إعداد الحساب، قوالب الأدوار، والاستثناءات الفردية</div>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                    </div>

                    {{-- Sticky 3-Pill Internal Switcher --}}
                    <div class="sup-modal-tabs-bar" role="tablist">
                        <button type="button" class="sup-modal-tab-btn active" data-sup-tab="basic">
                            <i class="fa-solid fa-id-card"></i>
                            <span>1. البيانات الأساسية والتفعيل</span>
                        </button>
                        <button type="button" class="sup-modal-tab-btn" data-sup-tab="roles">
                            <i class="fa-solid fa-key"></i>
                            <span>2. الأدوار ونطاق البيانات</span>
                            <span class="sup-tab-pill-badge" id="supTabRolesBadge">0 أدوار</span>
                        </button>
                        <button type="button" class="sup-modal-tab-btn" data-sup-tab="overrides">
                            <i class="fa-solid fa-sliders"></i>
                            <span>3. الاستثناءات الفردية والحقول المخفية</span>
                            <span class="sup-tab-pill-badge" id="supTabOverridesBadge">0 استثناء</span>
                        </button>
                    </div>

                    <div class="modal-body" id="supervisorModalBody">
                        {{-- Inline Live Preview Drawer (Toggled from Sticky Footer CTA) --}}
                        <div class="draft-preview-drawer d-none" id="draftPreviewDrawer">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <div class="fw-bold small" style="color: #1a4d2e;">
                                    <i class="fa-solid fa-shield-halved text-success ms-1"></i>
                                    معاينة الصلاحيات الفعلية النهائية قبل الحفظ
                                </div>
                                <button type="button" class="btn-action-icon action-archive" id="closeDraftPreviewBtn" title="إخفاء المعاينة">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                            <div id="livePreviewOutput" class="small text-muted">
                                اختر الأدوار أو الاستثناءات ثم اضغط «معاينة الصلاحيات الفعلية».
                            </div>
                        </div>

                        {{-- PANE 1: BASIC INFO & ONBOARDING --}}
                        <div class="sup-modal-pane" data-sup-pane="basic">
                            <div class="modal-section-card mb-3">
                                <h6 class="fw-bold mb-3" style="color: #1a4d2e;">
                                    <i class="fa-solid fa-user-pen text-success ms-1"></i>
                                    البيانات التعريفية والهيكل الإداري
                                </h6>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold small">الاسم الكامل <span class="text-danger">*</span></label>
                                        <input type="text" name="name" id="supName" class="form-control" placeholder="مثال: أحمد محمود" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold small">البريد الإلكتروني <span class="text-danger">*</span></label>
                                        <input type="email" name="email" id="supEmail" class="form-control" dir="ltr" placeholder="name@wartil.com" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold small">رقم الهاتف (اختياري)</label>
                                        <input type="text" name="phone" id="supPhone" class="form-control" dir="ltr" placeholder="+2010...">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small">القسم الإشرافي</label>
                                        <select name="department_id" id="supDepartment" class="form-select">
                                            <option value="">بدون قسم محدد</option>
                                            @foreach ($activeDepartments as $dept)
                                                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                            @endforeach
                                        </select>
                                        <div class="field-hint">اختيار القسم يبرز قوالب الأدوار المرتبطة به أولاً داخل تبويب الأدوار.</div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small">المدير المباشر</label>
                                        <select name="manager_id" id="supManager" class="form-select">
                                            <option value="">بدون مدير مباشر</option>
                                            @foreach ($eligibleManagers as $mgr)
                                                <option value="{{ $mgr->id }}">{{ $mgr->name }} ({{ $mgr->role === 'admin' ? 'مالك' : 'مشرف' }})</option>
                                            @endforeach
                                        </select>
                                        <div class="field-hint">لتنظيم التسلسل الإداري والمتابعة اليومية للفريق.</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Dual Onboarding Mode (Create Only) --}}
                            <div class="modal-section-card mb-3" id="onboardingModeSection">
                                <h6 class="fw-bold mb-2" style="color: #1a4d2e;">
                                    <i class="fa-solid fa-key text-success ms-1"></i>
                                    طريقة تفعيل حساب المشرف
                                </h6>
                                <div class="row g-3 mt-1">
                                    <div class="col-md-6">
                                        <input type="radio" class="onboarding-radio d-none" name="onboarding_mode"
                                            id="modeInvite" value="invite" checked>
                                        <label for="modeInvite" class="onboarding-option w-100">
                                            <div class="fw-bold text-dark mb-1">
                                                <i class="fa-solid fa-link text-success ms-1"></i>
                                                إرسال رابط تفعيل آمن (موصى به)
                                            </div>
                                            <div class="small text-muted">ينشئ الحساب بحالة «بانتظار التفعيل» مع رابط مشفر صالح 48 ساعة قابل للنسخ والإرسال بالبريد أو الواتساب.</div>
                                        </label>
                                    </div>
                                    <div class="col-md-6">
                                        <input type="radio" class="onboarding-radio d-none" name="onboarding_mode"
                                            id="modeInstant" value="instant">
                                        <label for="modeInstant" class="onboarding-option w-100">
                                            <div class="fw-bold text-dark mb-1">
                                                <i class="fa-solid fa-bolt text-warning ms-1"></i>
                                                تفعيل فوري بكلمة مرور
                                            </div>
                                            <div class="small text-muted">يعيّن كلمة مرور مباشرة ويصبح حساب المشرف نشطاً وجاهزاً للدخول فوراً.</div>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            {{-- Password Inputs --}}
                            <div class="modal-section-card d-none" id="supPasswordSection">
                                <h6 class="fw-bold mb-3" style="color: #1a4d2e;">
                                    <i class="fa-solid fa-lock text-success ms-1"></i>
                                    بيانات كلمة المرور
                                </h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small" id="supPasswordLabel">كلمة المرور (8 أحرف على الأقل)</label>
                                        <input type="password" name="password" id="supPassword" class="form-control" minlength="8">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small">تأكيد كلمة المرور</label>
                                        <input type="password" name="password_confirmation" id="supPasswordConfirm" class="form-control" minlength="8">
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- PANE 2: SMART ROLES & VISUAL DATA SCOPE CARDS --}}
                        <div class="sup-modal-pane d-none" data-sup-pane="roles">
                            <div class="modal-section-card mb-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <div>
                                        <h6 class="fw-bold mb-0" style="color: #1a4d2e;">
                                            <i class="fa-solid fa-key text-success ms-1"></i>
                                            قوالب الأدوار المسندة (<span id="selectedRolesCountBadge">0</span> محدد)
                                        </h6>
                                        <div class="field-hint mt-0">يمكنك إسناد أكثر من قالب دور معاً فتُدمج صلاحياتها تلقائياً بذكاء.</div>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="showOtherDeptRolesToggle" checked>
                                            <label class="form-check-label small fw-bold text-dark" for="showOtherDeptRolesToggle">
                                                عرض القوالب العامة والأقسام الأخرى
                                            </label>
                                        </div>
                                        <input type="text" id="supRoleSearch" class="form-control form-control-sm"
                                            style="width: 220px;" placeholder="ابحث في قوالب الأدوار...">
                                    </div>
                                </div>

                                <div id="smartRolesGroupsContainer"></div>
                            </div>

                            {{-- Visual Data Scope Cards --}}
                            <div class="modal-section-card">
                                <input type="hidden" name="scope_config_submitted" value="1">
                                <h6 class="fw-bold mb-2" style="color: #1a4d2e;">
                                    <i class="fa-solid fa-layer-group text-success ms-1"></i>
                                    نطاق البيانات الافتراضي للمشرف
                                </h6>
                                <div class="scope-info-strip">
                                    <i class="fa-solid fa-circle-info mt-1" style="color: #0d9488;"></i>
                                    <span>
                                        نطاق البيانات يحدّد السجلات التي تظهر للمشرف داخل الصفحات المسموحة له فقط
                                        (مثلاً: طلاب دولة معينة بدلاً من جميع طلاب المنصة).
                                    </span>
                                </div>
                                @php
                                    $scopeDescriptions = [
                                        'all' => 'وصول كامل لجميع سجلات الصفحات المسموحة للمشرف على مستوى المنصة بالكامل.',
                                        'department' => 'يعرض السجلات المطابقة لنطاق الفريق والقسم الإداري التابع له المشرف فقط.',
                                        'assigned' => 'يقتصر العرض على الطلاب أو المعلمين المُسندين للمشرف مباشرة.',
                                        'custom' => 'يتيح لك تحديد دول، مسارات تعليمية، أو فئات معلمين معينة ليرى المشرف سجلاتها فقط.',
                                    ];
                                @endphp
                                <div class="row g-2">
                                    @foreach ($scopes as $sKey => $sLabel)
                                        <div class="col-lg-3 col-sm-6">
                                            <input type="radio" class="scope-radio-input d-none sup-scope-radio" name="default_scope"
                                                id="supScope_{{ $sKey }}" value="{{ $sKey }}" {{ $sKey === 'all' ? 'checked' : '' }}>
                                            <label class="scope-radio-card" for="supScope_{{ $sKey }}">
                                                <div class="fw-bold small text-dark mb-1">{{ $sLabel }}</div>
                                                <div class="text-muted" style="font-size: 0.72rem; line-height: 1.5;">
                                                    {{ $scopeDescriptions[$sKey] ?? $sKey }}
                                                </div>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- Target Scope Criteria (Interactive Searchable Checkbox Pickers — Visible when custom scope is selected) --}}
                                <div class="mt-3 pt-3 border-top d-none" id="supCustomScopePanel">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                        <div class="fw-bold small" style="color: #1a4d2e;">
                                            <i class="fa-solid fa-filter text-success ms-1"></i>
                                            تحديد معايير نطاق البيانات المخصّص (اختر بنقرة واحدة بدون Ctrl)
                                        </div>
                                        <span class="badge rounded-pill" style="background: #fef3c7; color: #92400e; font-weight: 700;">
                                            <i class="fa-solid fa-shield-halved ms-1"></i>
                                            عند ترك المعايير فارغة لا تظهر أي سجلات حفاظاً على الأمان
                                        </span>
                                    </div>

                                    <div class="row g-3">
                                        {{-- 1. Countries Picker --}}
                                        <div class="col-lg-4">
                                            <div class="scope-picker-card" data-scope-card="countries">
                                                <div class="scope-picker-header">
                                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                                        <span class="scope-picker-title">
                                                            <i class="fa-solid fa-earth-africa" style="color: #0d9488;"></i>
                                                            <span>الدول المسموحة</span>
                                                        </span>
                                                        <span class="scope-count-badge" data-scope-count="countries">مختار: 0</span>
                                                    </div>
                                                    <div class="scope-picker-helper">
                                                        يقيّد المشرف بعرض طلاب واشتراكات الدول المختارة فقط.
                                                    </div>
                                                </div>
                                                @if (($scopeCountries ?? collect())->isNotEmpty())
                                                    <div class="scope-picker-toolbar">
                                                        <input type="text" class="form-control form-control-sm scope-picker-search"
                                                            data-scope-search="countries" placeholder="ابحث عن دولة...">
                                                        <div class="scope-picker-actions">
                                                            <button type="button" class="scope-action-link text-success" data-scope-select-all="countries">
                                                                <i class="fa-solid fa-check-double ms-1"></i>تحديد الكل
                                                            </button>
                                                            <button type="button" class="scope-action-link text-danger" data-scope-clear="countries">
                                                                <i class="fa-solid fa-xmark ms-1"></i>مسح
                                                            </button>
                                                        </div>
                                                    </div>
                                                    <div class="scope-picker-list" id="supScopeCountriesList">
                                                        @foreach ($scopeCountries as $country)
                                                            <label class="scope-check-item"
                                                                data-scope-item="countries"
                                                                data-search-text="{{ mb_strtolower(trim($country->name.' '.($country->code ?? '')), 'UTF-8') }}">
                                                                <input type="checkbox"
                                                                    class="form-check-input scope-check-input"
                                                                    name="scope_config[country_ids][]"
                                                                    value="{{ $country->id }}"
                                                                    data-scope-group="countries">
                                                                <span class="scope-check-label">{{ $country->name }}</span>
                                                                @if (! empty($country->code))
                                                                    <span class="scope-check-meta">{{ strtoupper($country->code) }}</span>
                                                                @endif
                                                            </label>
                                                        @endforeach
                                                        <div class="scope-empty-state d-none" data-scope-nomatch="countries">
                                                            <i class="fa-solid fa-magnifying-glass d-block mb-1 opacity-50"></i>
                                                            لا توجد دول مطابقة للبحث.
                                                        </div>
                                                    </div>
                                                @else
                                                    <div class="scope-empty-state">
                                                        <i class="fa-solid fa-earth-africa fs-4 d-block mb-2 opacity-25"></i>
                                                        <div class="fw-bold text-dark mb-1">لا توجد دول مضافة حالياً في النظام</div>
                                                        <div class="small">أضف أو فعّل الدول من قسم «الدول» في القائمة الجانبية لتظهر هنا تلقائياً.</div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- 2. Tracks Picker --}}
                                        <div class="col-lg-4">
                                            <div class="scope-picker-card" data-scope-card="tracks">
                                                <div class="scope-picker-header">
                                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                                        <span class="scope-picker-title">
                                                            <i class="fa-solid fa-route" style="color: #0d9488;"></i>
                                                            <span>المسارات التعليمية المسموحة</span>
                                                        </span>
                                                        <span class="scope-count-badge" data-scope-count="tracks">مختار: 0</span>
                                                    </div>
                                                    <div class="scope-picker-helper">
                                                        يقيّد المشرف بعرض المعلمين والحجوزات المرتبطة بالمسارات المختارة فقط.
                                                    </div>
                                                </div>
                                                @if (($scopeTracks ?? collect())->isNotEmpty())
                                                    <div class="scope-picker-toolbar">
                                                        <input type="text" class="form-control form-control-sm scope-picker-search"
                                                            data-scope-search="tracks" placeholder="ابحث عن مسار تعليمي...">
                                                        <div class="scope-picker-actions">
                                                            <button type="button" class="scope-action-link text-success" data-scope-select-all="tracks">
                                                                <i class="fa-solid fa-check-double ms-1"></i>تحديد الكل
                                                            </button>
                                                            <button type="button" class="scope-action-link text-danger" data-scope-clear="tracks">
                                                                <i class="fa-solid fa-xmark ms-1"></i>مسح
                                                            </button>
                                                        </div>
                                                    </div>
                                                    <div class="scope-picker-list" id="supScopeTracksList">
                                                        @foreach ($scopeTracks as $track)
                                                            <label class="scope-check-item"
                                                                data-scope-item="tracks"
                                                                data-search-text="{{ mb_strtolower((string) $track->name, 'UTF-8') }}">
                                                                <input type="checkbox"
                                                                    class="form-check-input scope-check-input"
                                                                    name="scope_config[track_ids][]"
                                                                    value="{{ $track->id }}"
                                                                    data-scope-group="tracks">
                                                                <span class="scope-check-label">{{ $track->name }}</span>
                                                                @if (($track->status ?? 'active') === 'stopped')
                                                                    <span class="scope-check-meta">متوقف</span>
                                                                @endif
                                                            </label>
                                                        @endforeach
                                                        <div class="scope-empty-state d-none" data-scope-nomatch="tracks">
                                                            <i class="fa-solid fa-magnifying-glass d-block mb-1 opacity-50"></i>
                                                            لا توجد مسارات مطابقة للبحث.
                                                        </div>
                                                    </div>
                                                @else
                                                    <div class="scope-empty-state">
                                                        <i class="fa-solid fa-route fs-4 d-block mb-2 opacity-25"></i>
                                                        <div class="fw-bold text-dark mb-1">لا توجد مسارات تعليمية مضافة حالياً</div>
                                                        <div class="small">أضف المسارات من قسم «المسارات» في القائمة الجانبية لتظهر هنا تلقائياً.</div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- 3. Teacher Categories Picker --}}
                                        <div class="col-lg-4">
                                            <div class="scope-picker-card" data-scope-card="categories">
                                                <div class="scope-picker-header">
                                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                                        <span class="scope-picker-title">
                                                            <i class="fa-solid fa-layer-group" style="color: #0d9488;"></i>
                                                            <span>فئات المعلمين المسموحة</span>
                                                        </span>
                                                        <span class="scope-count-badge" data-scope-count="categories">مختار: 0</span>
                                                    </div>
                                                    <div class="scope-picker-helper">
                                                        يقيّد المشرف بعرض المعلمين وطلبات السحب التابعة للفئات المختارة فقط.
                                                    </div>
                                                </div>
                                                @if (($scopeTeacherCategories ?? collect())->isNotEmpty())
                                                    <div class="scope-picker-toolbar">
                                                        <input type="text" class="form-control form-control-sm scope-picker-search"
                                                            data-scope-search="categories" placeholder="ابحث عن فئة معلمين...">
                                                        <div class="scope-picker-actions">
                                                            <button type="button" class="scope-action-link text-success" data-scope-select-all="categories">
                                                                <i class="fa-solid fa-check-double ms-1"></i>تحديد الكل
                                                            </button>
                                                            <button type="button" class="scope-action-link text-danger" data-scope-clear="categories">
                                                                <i class="fa-solid fa-xmark ms-1"></i>مسح
                                                            </button>
                                                        </div>
                                                    </div>
                                                    <div class="scope-picker-list" id="supScopeCategoriesList">
                                                        @foreach ($scopeTeacherCategories as $cat)
                                                            <label class="scope-check-item"
                                                                data-scope-item="categories"
                                                                data-search-text="{{ mb_strtolower((string) $cat->name, 'UTF-8') }}">
                                                                <input type="checkbox"
                                                                    class="form-check-input scope-check-input"
                                                                    name="scope_config[teacher_category_ids][]"
                                                                    value="{{ $cat->id }}"
                                                                    data-scope-group="categories">
                                                                <span class="scope-check-label">{{ $cat->name }}</span>
                                                            </label>
                                                        @endforeach
                                                        <div class="scope-empty-state d-none" data-scope-nomatch="categories">
                                                            <i class="fa-solid fa-magnifying-glass d-block mb-1 opacity-50"></i>
                                                            لا توجد فئات مطابقة للبحث.
                                                        </div>
                                                    </div>
                                                @else
                                                    <div class="scope-empty-state">
                                                        <i class="fa-solid fa-layer-group fs-4 d-block mb-2 opacity-25"></i>
                                                        <div class="fw-bold text-dark mb-1">لا توجد فئات معلمين مضافة حالياً</div>
                                                        <div class="small">أضف الفئات من قسم «فئات المعلمين» في القائمة الجانبية لتظهر هنا تلقائياً.</div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- PANE 3: CREATIVE 3-STATE MULTI-SELECT OVERRIDES MATRIX & SENSITIVE FIELDS --}}
                        <div class="sup-modal-pane d-none" data-sup-pane="overrides">
                            {{-- Top Overrides Toolbar --}}
                            <div class="ov-toolbar">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <div class="position-relative">
                                            <input type="text" id="overrideMatrixSearch" class="form-control form-control-sm"
                                                style="min-width: 230px; border-radius: 10px;"
                                                placeholder="ابحث عن صفحة أو إجراء...">
                                        </div>
                                        <button type="button" class="ov-filter-pill active" data-ov-filter="all">
                                            <i class="fa-solid fa-border-all"></i>
                                            <span>كل الوحدات</span>
                                        </button>
                                        <button type="button" class="ov-filter-pill" data-ov-filter="modified">
                                            <i class="fa-solid fa-sliders"></i>
                                            <span>المعدّلة فقط (<span id="ovModifiedCount">0</span>)</span>
                                        </button>
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <span class="ov-counter-badge ov-counter-allow">
                                            <i class="fa-solid fa-circle-check"></i>
                                            <span>سماح صريح: <strong id="ovAllowCount">0</strong></span>
                                        </span>
                                        <span class="ov-counter-badge ov-counter-deny">
                                            <i class="fa-solid fa-ban"></i>
                                            <span>منع صريح: <strong id="ovDenyCount">0</strong></span>
                                        </span>
                                        <button type="button" class="btn-soft btn-soft-rose" id="clearAllOverridesBtn">
                                            <i class="fa-solid fa-eraser"></i>
                                            <span>مسح كل الاستثناءات</span>
                                        </button>
                                    </div>
                                </div>
                                <div class="small text-muted">
                                    <i class="fa-solid fa-shield-halved text-success ms-1"></i>
                                    <strong>قاعدة الأمان:</strong> اختر <strong>«موروث»</strong> لتطبيق صلاحية قالب الدور، أو <strong>«سماح»</strong> لمنح صلاحية إضافية، أو <strong>«منع»</strong> لإلغاء صلاحية بشكل قاطع (المنع الصريح يغلب دائماً).
                                </div>
                            </div>

                            {{-- 3-State Multi-Select Module Cards Grid --}}
                            <div class="row g-3 mb-3" id="overridesMatrixGrid"></div>

                            {{-- Sensitive Fields Toggle Chips --}}
                            <div class="modal-section-card">
                                <h6 class="fw-bold mb-1" style="color: #1a4d2e;">
                                    <i class="fa-solid fa-eye-slash text-warning ms-1"></i>
                                    إخفاء حقول حساسة إضافية عن هذا المشرف
                                </h6>
                                <div class="field-hint mt-0 mb-3">يُدمج الإخفاء الفردي مع الحقول المخفية في قوالب الأدوار (الأكثر تقييداً يغلب دائماً).</div>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach ($sensitiveFields as $fKey => $fLabel)
                                        <div>
                                            <input type="checkbox" class="sensitive-chip-input d-none sup-hidden-field"
                                                id="sup_hf_{{ $fKey }}" name="hidden_fields[]" value="{{ $fKey }}">
                                            <label class="sensitive-chip-label" for="sup_hf_{{ $fKey }}">
                                                <i class="fa-solid fa-eye-slash"></i>
                                                <span>{{ $fLabel }}</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer d-flex flex-wrap justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <button type="button" class="btn-soft btn-soft-indigo" id="runLivePreviewBtn">
                                <i class="fa-solid fa-shield-halved"></i>
                                <span>معاينة الصلاحيات الفعلية</span>
                            </button>
                            <span class="small text-muted d-none d-md-inline" id="supFooterLiveSummary">0 أدوار • 0 استثناء</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn-wartil-ghost" data-bs-dismiss="modal">إلغاء</button>
                            <button type="submit" class="btn-wartil-primary px-4" id="saveSupervisorBtn">
                                <i class="fa-solid fa-check"></i>
                                <span>حفظ المشرف</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ============================================================
         MODAL 2: QUICK EFFECTIVE PERMISSIONS PREVIEW
         ============================================================ --}}
    <div class="modal fade sup-modal" id="previewPermissionsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                            style="width: 36px; height: 36px; background: rgba(255,255,255,0.16);">
                            <i class="fa-solid fa-shield-halved"></i>
                        </span>
                        <h5 class="modal-title fw-bold mb-0" id="effectivePreviewTitle">الصلاحيات الفعلية</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body" id="effectivePreviewBody">
                    <div class="text-center py-4 text-muted">جاري تحميل الصلاحيات...</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-wartil-ghost" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================
         MODAL 3: CREATE / EDIT DEPARTMENT
         ============================================================ --}}
    <div class="modal fade sup-modal" id="departmentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form id="departmentForm" method="POST" action="{{ route('admin.departments.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="deptFormMethod" value="POST">

                    <div class="modal-header">
                        <div class="d-flex align-items-center gap-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                                style="width: 36px; height: 36px; background: rgba(255,255,255,0.16);">
                                <i class="fa-solid fa-building-user"></i>
                            </span>
                            <h5 class="modal-title fw-bold mb-0" id="departmentModalTitle">إضافة قسم جديد</h5>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                    </div>

                    <div class="modal-body">
                        <div class="modal-section-card">
                            <div class="mb-3">
                                <label class="form-label fw-bold small">اسم القسم <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="deptName" class="form-control" placeholder="مثال: إشراف المعلمين" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold small">مدير القسم</label>
                                <select name="manager_id" id="deptManager" class="form-select">
                                    <option value="">غير محدد</option>
                                    @foreach ($eligibleManagers as $mgr)
                                        <option value="{{ $mgr->id }}">{{ $mgr->name }}</option>
                                    @endforeach
                                </select>
                                <div class="field-hint">يساعد في تنظيم التسلسل الإداري وتوزيع المسؤوليات داخل القسم.</div>
                            </div>
                            <div class="mb-0">
                                <label class="form-label fw-bold small">الوصف</label>
                                <textarea name="description" id="deptDesc" class="form-control" rows="3"
                                    placeholder="مهام القسم والمسؤوليات الإشرافية..."></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn-wartil-ghost" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn-wartil-primary px-4">
                            <i class="fa-solid fa-check"></i>
                            <span>حفظ القسم</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ============================================================
         MODAL 4: CREATE / EDIT ROLE TEMPLATE (SCROLLABLE PERMISSIONS MATRIX)
         ============================================================ --}}
    <div class="modal fade sup-modal" id="roleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form id="roleForm" method="POST" action="{{ route('admin.roles.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="roleFormMethod" value="POST">

                    <div class="modal-header">
                        <div class="d-flex align-items-center gap-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                                style="width: 38px; height: 38px; background: rgba(255,255,255,0.16);">
                                <i class="fa-solid fa-key"></i>
                            </span>
                            <div>
                                <h5 class="modal-title fw-bold mb-0" id="roleModalTitle">إنشاء قالب دور جديد</h5>
                                <div class="small opacity-75">تحديد النطاق، الحقول المخفية، ومصفوفة الصلاحيات (المنع الافتراضي)</div>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                    </div>

                    <div class="modal-body">
                        <div class="modal-section-card mb-3">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">اسم قالب الدور <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="roleName" class="form-control"
                                        placeholder="مثال: مراجع طلبات المعلمين" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">القسم المرتبط (اختياري)</label>
                                    <select name="department_id" id="roleDepartment" class="form-select">
                                        <option value="">قالب عام (متاح لجميع الأقسام)</option>
                                        @foreach ($activeDepartments as $dept)
                                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                    <div class="field-hint">ربط القالب بقسم يجعله يظهر أولاً عند اختيار نفس القسم للمشرف.</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small">وصف القالب</label>
                                    <input type="text" name="description" id="roleDesc" class="form-control"
                                        placeholder="وصف مختصر يوضح متى يُستخدم هذا القالب...">
                                </div>
                            </div>
                        </div>

                        {{-- Data Scope Radio Cards --}}
                        <div class="modal-section-card mb-3">
                            <label class="form-label fw-bold small d-block mb-2" style="color: #1a4d2e;">
                                <i class="fa-solid fa-layer-group text-success ms-1"></i>
                                نطاق البيانات الافتراضي <span class="text-danger">*</span>
                            </label>
                            <div class="row g-2">
                                @foreach ($scopes as $sKey => $sLabel)
                                    <div class="col-lg-3 col-sm-6">
                                        <input type="radio" class="scope-radio-input d-none" name="default_scope"
                                            id="roleScope_{{ $sKey }}" value="{{ $sKey }}" {{ $sKey === 'all' ? 'checked' : '' }}>
                                        <label class="scope-radio-card" for="roleScope_{{ $sKey }}">
                                            <div class="fw-bold small text-dark">{{ $sLabel }}</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $sKey }}</div>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Sensitive Fields Toggle Chips --}}
                        <div class="modal-section-card mb-3">
                            <label class="form-label fw-bold small d-block mb-2" style="color: #1a4d2e;">
                                <i class="fa-solid fa-eye-slash text-warning ms-1"></i>
                                إخفاء الحقول الحساسة لهذا القالب
                            </label>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($sensitiveFields as $fKey => $fLabel)
                                    <div>
                                        <input type="checkbox" class="sensitive-chip-input d-none role-hidden-field"
                                            id="role_hf_{{ $fKey }}" name="hidden_fields[]" value="{{ $fKey }}">
                                        <label class="sensitive-chip-label" for="role_hf_{{ $fKey }}">
                                            <i class="fa-solid fa-eye-slash"></i>
                                            <span>{{ $fLabel }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Interactive Permissions Matrix --}}
                        <div class="modal-section-card">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                <div>
                                    <label class="form-label fw-bold mb-0" style="color: #1a4d2e;">
                                        <i class="fa-solid fa-table-cells ms-1 text-success"></i>
                                        مصفوفة الصلاحيات (<span id="roleSelectedPermsCount">0</span> صلاحية محددة)
                                    </label>
                                    <div class="field-hint mt-0">اختر الإجراءات المسموحة فقط؛ أي إجراء غير محدد يبقى ممنوعاً تلقائياً.</div>
                                </div>
                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    <input type="text" id="roleMatrixSearch" class="form-control form-control-sm"
                                        style="width: 200px;" placeholder="ابحث عن وحدة...">
                                    <button type="button" class="btn-soft btn-soft-emerald" id="selectAllPermsBtn">
                                        <i class="fa-solid fa-check-double"></i>
                                        <span>تحديد الكل</span>
                                    </button>
                                    <button type="button" class="btn-soft btn-soft-slate" id="clearAllPermsBtn">
                                        <i class="fa-solid fa-eraser"></i>
                                        <span>إلغاء الكل</span>
                                    </button>
                                </div>
                            </div>

                            <div class="row g-3" id="roleMatrixCardsGrid">
                                @foreach ($modules as $modKey => $modDef)
                                    <div class="col-lg-4 col-md-6 role-matrix-col" data-module-search="{{ mb_strtolower($modDef['label'] . ' ' . $modKey) }}">
                                        <div class="matrix-module-card">
                                            <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                                                <span class="fw-bold small text-dark">
                                                    <i class="fa-solid {{ $modDef['icon'] }} text-success ms-1"></i>
                                                    {{ $modDef['label'] }}
                                                </span>
                                                <button type="button" class="btn-soft btn-soft-teal py-1 px-2 toggle-module-btn"
                                                    style="font-size: 0.72rem;" data-module="{{ $modKey }}">تحديد الكل</button>
                                            </div>
                                            <div class="d-flex flex-wrap gap-2">
                                                @foreach ($modDef['actions'] as $actKey)
                                                    <label class="perm-pill-check">
                                                        <input type="checkbox" class="form-check-input role-perm-cb mt-0"
                                                            data-module="{{ $modKey }}" name="permissions[]"
                                                            value="{{ $modKey }}.{{ $actKey }}">
                                                        <span>{{ $actionLabels[$actKey] ?? $actKey }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn-wartil-ghost" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn-wartil-primary px-4">
                            <i class="fa-solid fa-check"></i>
                            <span>حفظ قالب الدور</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (function () {
            const csrfToken = @js(csrf_token());
            const previewUrl = @js(route('admin.supervisors.preview-permissions'));
            const modulesRegistry = @js($modules);
            const actionLabels = @js($actionLabels);
            const activeRolesList = @js($activeRolesPayload);
            const departmentsMap = Object.fromEntries(@js($departmentsPayload).map(d => [String(d.id), d]));
            const supervisorsMap = @js($supervisorsPayload);
            const rolesMap = @js($rolesPayload);

            const storeSupUrl = @js(route('admin.supervisors.store'));
            const storeDeptUrl = @js(route('admin.departments.store'));
            const storeRoleUrl = @js(route('admin.roles.store'));
            const supPerms = {
                canCreate: @js((bool) $canCreate),
                canEdit: @js((bool) $canEdit),
                canSuspend: @js((bool) $canSuspend),
                canArchive: @js((bool) $canArchive),
            };

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            // ============================================================
            // 1. COPY INVITATION URL & SAFE PERMANENT DELETE CONFIRMATION
            // ============================================================
            const copyBtn = document.getElementById('copyInviteBtn');
            const inviteInput = document.getElementById('generatedInviteUrl');
            const inviteBannerEl = document.getElementById('ajaxInviteBannerContainer');
            const inviteSupNameEl = document.getElementById('ajaxInviteSupName');
            const inviteWaLinkEl = document.getElementById('ajaxInviteWhatsappLink');
            document.getElementById('dismissInviteBannerBtn')?.addEventListener('click', () => {
                inviteBannerEl?.classList.add('d-none');
            });
            if (copyBtn && inviteInput) {
                copyBtn.addEventListener('click', () => {
                    inviteInput.select();
                    navigator.clipboard?.writeText(inviteInput.value).catch(() => document.execCommand('copy'));
                    copyBtn.innerHTML = '<i class="fa-solid fa-check"></i><span>تم النسخ</span>';
                    setTimeout(() => {
                        copyBtn.innerHTML = '<i class="fa-regular fa-copy"></i><span>نسخ رابط التفعيل</span>';
                    }, 2000);
                });
            }

            // ============================================================
            // 1B. SEAMLESS ZERO-RELOAD AJAX SUPERVISOR ACTIONS ENGINE
            // ============================================================
            const ajaxToast = typeof Swal !== 'undefined'
                ? Swal.mixin({
                    toast: true,
                    position: 'top-start',
                    showConfirmButton: false,
                    timer: 3500,
                    timerProgressBar: true,
                    didOpen: (toast) => {
                        toast.addEventListener('mouseenter', Swal.stopTimer);
                        toast.addEventListener('mouseleave', Swal.resumeTimer);
                    }
                })
                : null;

            function showFeedbackToast(icon, title) {
                if (ajaxToast) {
                    ajaxToast.fire({ icon, title });
                } else {
                    alert(title);
                }
            }

            function updateLiveKpis(kpis) {
                if (!kpis || typeof kpis !== 'object') return;
                Object.keys(kpis).forEach(key => {
                    const rawVal = Number(kpis[key] ?? 0);
                    document.querySelectorAll(`[data-kpi="${key}"]`).forEach(el => {
                        const formatted = el.classList.contains('badge')
                            ? String(rawVal)
                            : rawVal.toLocaleString('en-US');
                        if (el.textContent.trim() !== formatted) {
                            el.textContent = formatted;
                            el.classList.remove('kpi-pulse');
                            void el.offsetWidth;
                            el.classList.add('kpi-pulse');
                        }
                    });
                });
            }

            function showLiveInviteBanner(supervisorName, inviteUrl, whatsappUrl) {
                if (!inviteBannerEl || !inviteInput) return;
                if (inviteSupNameEl) inviteSupNameEl.textContent = supervisorName || 'مشرف جديد';
                inviteInput.value = inviteUrl || '';
                if (inviteWaLinkEl && whatsappUrl) {
                    inviteWaLinkEl.setAttribute('href', whatsappUrl);
                }
                inviteBannerEl.classList.remove('d-none');
                inviteBannerEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            function buildDesktopActionsHtml(sup) {
                const id = escapeHtml(sup.id);
                const name = escapeHtml(sup.name);
                const statusUrl = escapeHtml(sup.status_url);
                const resendUrl = escapeHtml(sup.resend_invite_url);
                const deleteUrl = escapeHtml(sup.delete_url);
                const blockReason = escapeHtml(sup.delete_block_reason || 'لا يمكن الحذف لوجود نشاط سابق — استخدم الأرشفة');
                let html = '';

                html += `<button type="button" class="btn-action-icon action-preview btn-preview-sup" data-supervisor-id="${id}" data-supervisor-name="${name}" title="معاينة الصلاحيات الفعلية"><i class="fa-solid fa-eye"></i></button>`;

                if (supPerms.canEdit && !sup.is_self) {
                    html += `<button type="button" class="btn-action-icon action-edit btn-edit-sup" data-supervisor-id="${id}" title="تعديل البيانات والصلاحيات"><i class="fa-solid fa-pen"></i></button>`;
                }

                if (sup.status === 'invited' && (supPerms.canCreate || supPerms.canEdit)) {
                    html += `<form method="POST" action="${resendUrl}" class="d-inline js-sup-ajax-action" data-action-type="resend_invite" data-supervisor-id="${id}" data-supervisor-name="${name}"><input type="hidden" name="_token" value="${escapeHtml(csrfToken)}"><button type="submit" class="btn-action-icon action-invite" title="إعادة إرسال رابط التفعيل"><i class="fa-solid fa-paper-plane"></i></button></form>`;
                }

                if (supPerms.canSuspend && !sup.is_self) {
                    if (sup.status === 'active') {
                        html += `<form method="POST" action="${statusUrl}" class="d-inline js-sup-ajax-action" data-action-type="suspend" data-supervisor-id="${id}" data-supervisor-name="${name}"><input type="hidden" name="_token" value="${escapeHtml(csrfToken)}"><input type="hidden" name="_method" value="PATCH"><input type="hidden" name="status" value="suspended"><button type="submit" class="btn-action-icon action-suspend" title="إيقاف الحساب فوراً"><i class="fa-solid fa-ban"></i></button></form>`;
                    } else if (sup.status === 'suspended' || sup.status === 'archived') {
                        html += `<form method="POST" action="${statusUrl}" class="d-inline js-sup-ajax-action" data-action-type="activate" data-supervisor-id="${id}" data-supervisor-name="${name}"><input type="hidden" name="_token" value="${escapeHtml(csrfToken)}"><input type="hidden" name="_method" value="PATCH"><input type="hidden" name="status" value="active"><button type="submit" class="btn-action-icon action-activate" title="تنشيط الحساب"><i class="fa-solid fa-circle-check"></i></button></form>`;
                    }
                }

                if (supPerms.canArchive && sup.status !== 'archived' && !sup.is_self) {
                    html += `<form method="POST" action="${statusUrl}" class="d-inline js-sup-ajax-action" data-action-type="archive" data-supervisor-id="${id}" data-supervisor-name="${name}"><input type="hidden" name="_token" value="${escapeHtml(csrfToken)}"><input type="hidden" name="_method" value="PATCH"><input type="hidden" name="status" value="archived"><button type="submit" class="btn-action-icon action-archive" title="أرشفة الحساب"><i class="fa-solid fa-box-archive"></i></button></form>`;
                }

                if (supPerms.canArchive && !sup.is_self) {
                    if (sup.can_delete) {
                        html += `<form method="POST" action="${deleteUrl}" class="d-inline js-sup-ajax-action" data-action-type="delete" data-supervisor-id="${id}" data-supervisor-name="${name}"><input type="hidden" name="_token" value="${escapeHtml(csrfToken)}"><input type="hidden" name="_method" value="DELETE"><button type="submit" class="btn-action-icon action-delete btn-soft-danger" title="حذف نهائي (مشرف جديد بدون نشاط)"><i class="fa-solid fa-trash-alt"></i></button></form>`;
                    } else {
                        html += `<button type="button" class="btn-action-icon action-locked" disabled title="${blockReason}" aria-label="لا يمكن الحذف النهائي"><i class="fa-solid fa-trash-alt"></i></button>`;
                    }
                }

                return html;
            }

            function buildMobileActionsHtml(sup) {
                const id = escapeHtml(sup.id);
                const name = escapeHtml(sup.name);
                const statusUrl = escapeHtml(sup.status_url);
                const resendUrl = escapeHtml(sup.resend_invite_url);
                const deleteUrl = escapeHtml(sup.delete_url);
                const blockReason = escapeHtml(sup.delete_block_reason || 'لا يمكن الحذف لوجود نشاط سابق — استخدم الأرشفة');
                let html = '';

                html += `<button type="button" class="btn-soft btn-soft-indigo btn-preview-sup flex-fill" data-supervisor-id="${id}" data-supervisor-name="${name}"><i class="fa-solid fa-eye"></i><span>الصلاحيات</span></button>`;

                if (supPerms.canEdit && !sup.is_self) {
                    html += `<button type="button" class="btn-soft btn-soft-teal btn-edit-sup flex-fill" data-supervisor-id="${id}"><i class="fa-solid fa-pen"></i><span>تعديل</span></button>`;
                }

                if (sup.status === 'invited' && (supPerms.canCreate || supPerms.canEdit)) {
                    html += `<form method="POST" action="${resendUrl}" class="flex-fill js-sup-ajax-action" data-action-type="resend_invite" data-supervisor-id="${id}" data-supervisor-name="${name}"><input type="hidden" name="_token" value="${escapeHtml(csrfToken)}"><button type="submit" class="btn-soft btn-soft-amber w-100"><i class="fa-solid fa-paper-plane"></i><span>إعادة الدعوة</span></button></form>`;
                }

                if (supPerms.canSuspend && !sup.is_self) {
                    if (sup.status === 'active') {
                        html += `<form method="POST" action="${statusUrl}" class="flex-fill js-sup-ajax-action" data-action-type="suspend" data-supervisor-id="${id}" data-supervisor-name="${name}"><input type="hidden" name="_token" value="${escapeHtml(csrfToken)}"><input type="hidden" name="_method" value="PATCH"><input type="hidden" name="status" value="suspended"><button type="submit" class="btn-soft btn-soft-rose w-100"><i class="fa-solid fa-ban"></i><span>إيقاف</span></button></form>`;
                    } else if (sup.status === 'suspended' || sup.status === 'archived') {
                        html += `<form method="POST" action="${statusUrl}" class="flex-fill js-sup-ajax-action" data-action-type="activate" data-supervisor-id="${id}" data-supervisor-name="${name}"><input type="hidden" name="_token" value="${escapeHtml(csrfToken)}"><input type="hidden" name="_method" value="PATCH"><input type="hidden" name="status" value="active"><button type="submit" class="btn-soft btn-soft-emerald w-100"><i class="fa-solid fa-circle-check"></i><span>تنشيط</span></button></form>`;
                    }
                }

                if (supPerms.canArchive && sup.status !== 'archived' && !sup.is_self) {
                    html += `<form method="POST" action="${statusUrl}" class="flex-fill js-sup-ajax-action" data-action-type="archive" data-supervisor-id="${id}" data-supervisor-name="${name}"><input type="hidden" name="_token" value="${escapeHtml(csrfToken)}"><input type="hidden" name="_method" value="PATCH"><input type="hidden" name="status" value="archived"><button type="submit" class="btn-soft btn-soft-slate w-100"><i class="fa-solid fa-box-archive"></i><span>أرشفة</span></button></form>`;
                }

                if (supPerms.canArchive && !sup.is_self) {
                    if (sup.can_delete) {
                        html += `<form method="POST" action="${deleteUrl}" class="flex-fill js-sup-ajax-action" data-action-type="delete" data-supervisor-id="${id}" data-supervisor-name="${name}"><input type="hidden" name="_token" value="${escapeHtml(csrfToken)}"><input type="hidden" name="_method" value="DELETE"><button type="submit" class="btn-soft btn-soft-rose w-100" title="حذف نهائي (مشرف جديد بدون نشاط)"><i class="fa-solid fa-trash-alt"></i><span>حذف نهائي</span></button></form>`;
                    } else {
                        html += `<button type="button" class="btn-action-icon action-locked" disabled title="${blockReason}" aria-label="لا يمكن الحذف النهائي"><i class="fa-solid fa-trash-alt"></i></button>`;
                    }
                }

                return html;
            }

            function syncSupervisorRowInPlace(sup) {
                if (!sup || !sup.id) return;
                const key = String(sup.id);
                if (supervisorsMap[key]) {
                    Object.assign(supervisorsMap[key], {
                        status: sup.status,
                        status_label: sup.status_label,
                        can_delete: sup.can_delete,
                        delete_block_reason: sup.delete_block_reason,
                        status_url: sup.status_url,
                        resend_invite_url: sup.resend_invite_url,
                        delete_url: sup.delete_url,
                    });
                }

                document.querySelectorAll(`[data-sup-status-badge="${key}"]`).forEach(badge => {
                    badge.className = `status-pill status-${sup.status}`;
                    badge.textContent = sup.status_label || sup.status;
                });

                const desktopActions = document.querySelector(`[data-sup-desktop-actions="${key}"]`);
                if (desktopActions) desktopActions.innerHTML = buildDesktopActionsHtml(sup);

                const mobileActions = document.querySelector(`[data-sup-mobile-actions="${key}"]`);
                if (mobileActions) mobileActions.innerHTML = buildMobileActionsHtml(sup);
            }

            function removeSupervisorRowSmoothly(supId) {
                const key = String(supId);
                delete supervisorsMap[key];

                const row = document.querySelector(`[data-supervisor-row="${key}"]`);
                const card = document.querySelector(`[data-supervisor-card="${key}"]`);
                [row, card].forEach(el => el?.classList.add('row-fade-out'));

                setTimeout(() => {
                    row?.remove();
                    card?.remove();

                    const tbody = document.getElementById('supervisorsDesktopTbody');
                    if (tbody && tbody.querySelectorAll('tr[data-supervisor-row]').length === 0) {
                        tbody.innerHTML = '<tr data-empty-supervisors-row="1"><td colspan="7" class="text-center py-5 text-muted"><i class="fa-solid fa-user-shield fs-2 d-block mb-2 opacity-25"></i>لا يوجد مشرفون مطابقون لمعايير البحث الحالية.</td></tr>';
                    }

                    const mobileList = document.getElementById('supervisorsMobileList');
                    if (mobileList && mobileList.querySelectorAll('[data-supervisor-card]').length === 0) {
                        mobileList.innerHTML = '<div class="text-center py-4 text-muted" data-empty-supervisors-card="1">لا يوجد مشرفون حالياً.</div>';
                    }
                }, 280);
            }

            document.addEventListener('submit', async (e) => {
                const form = e.target.closest('.js-sup-ajax-action');
                if (!form) return;

                e.preventDefault();
                if (form.dataset.busy === '1') return;

                const actionType = form.getAttribute('data-action-type') || '';
                const supName = form.getAttribute('data-supervisor-name') || 'المشرف';

                const confirmMap = {
                    delete: {
                        title: 'هل أنت متأكد من الحذف النهائي؟',
                        text: `سيتم مسح حساب المشرف (${supName}) بالكامل ولا يمكن التراجع عن هذا الإجراء.`,
                        confirmText: 'نعم، احذف نهائياً',
                        confirmColor: '#e11d48',
                    },
                    suspend: {
                        title: 'تأكيد إيقاف الحساب',
                        text: `سيتم إيقاف حساب المشرف (${supName}) فوراً ومنعه من الدخول إلى لوحة التحكم.`,
                        confirmText: 'نعم، أوقف الحساب',
                        confirmColor: '#e11d48',
                    },
                    archive: {
                        title: 'تأكيد أرشفة الحساب',
                        text: `سيتم أرشفة حساب المشرف (${supName}) مع الحفاظ على كامل سجلاته التاريخية.`,
                        confirmText: 'نعم، أرشف الحساب',
                        confirmColor: '#475569',
                    },
                };

                if (confirmMap[actionType]) {
                    const cfg = confirmMap[actionType];
                    let confirmed = false;
                    if (typeof Swal !== 'undefined') {
                        const res = await Swal.fire({
                            icon: 'warning',
                            title: cfg.title,
                            text: cfg.text,
                            showCancelButton: true,
                            confirmButtonColor: cfg.confirmColor,
                            cancelButtonColor: '#64748b',
                            confirmButtonText: cfg.confirmText,
                            cancelButtonText: 'إلغاء',
                        });
                        confirmed = res.isConfirmed;
                    } else {
                        confirmed = window.confirm(`${cfg.title}\n${cfg.text}`);
                    }
                    if (!confirmed) return;
                }

                const submitBtn = form.querySelector('button[type="submit"]');
                const originalHtml = submitBtn ? submitBtn.innerHTML : '';
                form.dataset.busy = '1';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
                }

                try {
                    const formData = new FormData(form);
                    const methodOverride = (formData.get('_method') || form.method || 'POST').toString().toUpperCase();
                    const payload = {};
                    formData.forEach((val, key) => {
                        if (key !== '_token' && key !== '_method') {
                            payload[key] = val;
                        }
                    });

                    const response = await fetch(form.action, {
                        method: methodOverride,
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: methodOverride === 'GET' ? undefined : JSON.stringify(payload),
                    });

                    let data = {};
                    try {
                        data = await response.json();
                    } catch (_) {
                        data = {};
                    }

                    if (!response.ok || data.status === false) {
                        throw new Error(data.message || 'تعذر تنفيذ الإجراء، يرجى المحاولة مرة أخرى.');
                    }

                    if (data.kpis) {
                        updateLiveKpis(data.kpis);
                    }

                    if (actionType === 'delete' && data.deleted_id) {
                        removeSupervisorRowSmoothly(data.deleted_id);
                    } else if (data.supervisor) {
                        syncSupervisorRowInPlace(data.supervisor);
                    }

                    if (actionType === 'resend_invite' && (data.invitation_url || data.activation_url)) {
                        showLiveInviteBanner(
                            data.supervisor_name || supName,
                            data.invitation_url || data.activation_url,
                            data.whatsapp_url
                        );
                    }

                    showFeedbackToast('success', data.message || 'تم تنفيذ الإجراء بنجاح.');
                } catch (err) {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalHtml;
                    }
                    showFeedbackToast('error', err?.message || 'حدث خطأ غير متوقع أثناء تنفيذ الإجراء.');
                } finally {
                    form.dataset.busy = '0';
                }
            });

            document.querySelectorAll('.confirm-permanent-delete').forEach(form => {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const title = form.getAttribute('data-delete-title') || 'تأكيد الحذف النهائي';
                    const text = form.getAttribute('data-delete-text') || 'لا يمكن التراجع عن هذا الإجراء.';

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: title,
                            text: text,
                            showCancelButton: true,
                            confirmButtonColor: '#e11d48',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'نعم، احذف نهائياً',
                            cancelButtonText: 'إلغاء'
                        }).then(result => {
                            if (result.isConfirmed) {
                                form.submit();
                            }
                        });
                    } else if (window.confirm(title + '\n' + text)) {
                        form.submit();
                    }
                });
            });

            // ============================================================
            // 2. SUPERVISOR MODAL INTERNAL 3-PILL TAB SWITCHER
            // ============================================================
            const supModalBody = document.getElementById('supervisorModalBody');
            const supTabButtons = document.querySelectorAll('.sup-modal-tab-btn');
            const supTabPanes = document.querySelectorAll('.sup-modal-pane');

            function switchSupervisorModalTab(tabKey) {
                supTabButtons.forEach(btn => {
                    btn.classList.toggle('active', btn.getAttribute('data-sup-tab') === tabKey);
                });
                supTabPanes.forEach(pane => {
                    pane.classList.toggle('d-none', pane.getAttribute('data-sup-pane') !== tabKey);
                });
                if (supModalBody) {
                    supModalBody.scrollTop = 0;
                }
            }

            supTabButtons.forEach(btn => {
                btn.addEventListener('click', () => switchSupervisorModalTab(btn.getAttribute('data-sup-tab')));
            });

            // ============================================================
            // 3. SMART FLEXIBLE DEPARTMENT -> ROLE PICKER
            // ============================================================
            const selectedSupRoleIds = new Set();
            const supDepartmentSelect = document.getElementById('supDepartment');
            const supManagerSelect = document.getElementById('supManager');
            const showOtherToggle = document.getElementById('showOtherDeptRolesToggle');
            const roleSearchInput = document.getElementById('supRoleSearch');
            const smartRolesContainer = document.getElementById('smartRolesGroupsContainer');
            const hiddenRolesContainer = document.getElementById('selectedRolesHiddenInputs');
            const selectedRolesBadge = document.getElementById('selectedRolesCountBadge');
            const supTabRolesBadge = document.getElementById('supTabRolesBadge');
            const supFooterLiveSummary = document.getElementById('supFooterLiveSummary');

            // ============================================================
            // 4. CREATIVE 3-STATE MULTI-SELECT OVERRIDES MATRIX
            // ============================================================
            const overrideState = new Map(); // key: "module.action" => "allow" | "deny"
            let ovActiveFilter = 'all';
            const overridesMatrixGrid = document.getElementById('overridesMatrixGrid');
            const overridesHiddenInputs = document.getElementById('overridesHiddenInputs');
            const ovSearchInput = document.getElementById('overrideMatrixSearch');
            const ovFilterPills = document.querySelectorAll('.ov-filter-pill');
            const ovModifiedCountEl = document.getElementById('ovModifiedCount');
            const ovAllowCountEl = document.getElementById('ovAllowCount');
            const ovDenyCountEl = document.getElementById('ovDenyCount');
            const supTabOverridesBadge = document.getElementById('supTabOverridesBadge');

            function updateLiveBadges() {
                const rolesCount = selectedSupRoleIds.size;
                let allowCount = 0;
                let denyCount = 0;
                overrideState.forEach(effect => {
                    if (effect === 'allow') allowCount++;
                    else if (effect === 'deny') denyCount++;
                });
                const totalOv = allowCount + denyCount;

                if (selectedRolesBadge) selectedRolesBadge.textContent = String(rolesCount);
                if (supTabRolesBadge) supTabRolesBadge.textContent = `${rolesCount} أدوار`;
                if (supTabOverridesBadge) supTabOverridesBadge.textContent = `${totalOv} استثناء`;
                if (ovModifiedCountEl) ovModifiedCountEl.textContent = String(totalOv);
                if (ovAllowCountEl) ovAllowCountEl.textContent = String(allowCount);
                if (ovDenyCountEl) ovDenyCountEl.textContent = String(denyCount);
                if (supFooterLiveSummary) {
                    supFooterLiveSummary.textContent = `${rolesCount} أدوار • ${totalOv} استثناء`;
                }
            }

            function syncOverridesHiddenInputs() {
                if (!overridesHiddenInputs) return;
                overridesHiddenInputs.innerHTML = '';
                let idx = 0;
                overrideState.forEach((effect, key) => {
                    const dotPos = key.indexOf('.');
                    if (dotPos === -1) return;
                    const mod = key.slice(0, dotPos);
                    const act = key.slice(dotPos + 1);

                    [
                        ['module', mod],
                        ['action', act],
                        ['effect', effect],
                    ].forEach(([field, val]) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = `overrides[${idx}][${field}]`;
                        input.value = val;
                        overridesHiddenInputs.appendChild(input);
                    });
                    idx++;
                });
                updateLiveBadges();
            }

            function getOverridesArrayForPreview() {
                const list = [];
                overrideState.forEach((effect, key) => {
                    const dotPos = key.indexOf('.');
                    if (dotPos === -1) return;
                    list.push({
                        module: key.slice(0, dotPos),
                        action: key.slice(dotPos + 1),
                        effect: effect,
                    });
                });
                return list;
            }

            function setOverrideActionState(modKey, actKey, nextState) {
                const composite = `${modKey}.${actKey}`;
                if (nextState === 'allow' || nextState === 'deny') {
                    overrideState.set(composite, nextState);
                } else {
                    overrideState.delete(composite);
                }
                syncOverridesHiddenInputs();
                renderOverridesMatrix();
            }

            function setModuleBulkOverride(modKey, nextState) {
                const actions = (modulesRegistry[modKey]?.actions) || [];
                actions.forEach(actKey => {
                    const composite = `${modKey}.${actKey}`;
                    if (nextState === 'allow' || nextState === 'deny') {
                        overrideState.set(composite, nextState);
                    } else {
                        overrideState.delete(composite);
                    }
                });
                syncOverridesHiddenInputs();
                renderOverridesMatrix();
            }

            function renderOverridesMatrix() {
                if (!overridesMatrixGrid) return;
                const query = (ovSearchInput?.value || '').trim().toLowerCase();
                const moduleKeys = Object.keys(modulesRegistry);
                let cardsHtml = '';

                moduleKeys.forEach(modKey => {
                    const modDef = modulesRegistry[modKey] || {};
                    const modLabel = String(modDef.label || modKey);
                    const modIcon = String(modDef.icon || 'fa-cube');
                    const actions = Array.isArray(modDef.actions) ? modDef.actions : [];

                    let modOverrideCount = 0;
                    actions.forEach(actKey => {
                        if (overrideState.has(`${modKey}.${actKey}`)) modOverrideCount++;
                    });

                    if (ovActiveFilter === 'modified' && modOverrideCount === 0) {
                        return;
                    }

                    const modMatchesQuery = !query
                        || modLabel.toLowerCase().includes(query)
                        || modKey.toLowerCase().includes(query);

                    const visibleActions = actions.filter(actKey => {
                        if (modMatchesQuery) return true;
                        const actLabel = String(actionLabels[actKey] || actKey).toLowerCase();
                        return actLabel.includes(query) || actKey.toLowerCase().includes(query);
                    });

                    if (visibleActions.length === 0) {
                        return;
                    }

                    const badgeHtml = modOverrideCount > 0
                        ? `<span class="badge bg-success-subtle text-success rounded-pill">${modOverrideCount} استثناء</span>`
                        : `<span class="badge bg-light border text-muted rounded-pill">موروث</span>`;

                    const actionRowsHtml = visibleActions.map(actKey => {
                        const actLabel = String(actionLabels[actKey] || actKey);
                        const state = overrideState.get(`${modKey}.${actKey}`) || 'inherited';
                        const rowCls = state === 'allow' ? 'state-allow' : (state === 'deny' ? 'state-deny' : '');

                        return `
                            <div class="ov-action-row ${rowCls}">
                                <span class="ov-action-label">${escapeHtml(actLabel)}</span>
                                <div class="ov-tri-segment" role="group" aria-label="${escapeHtml(modLabel)} - ${escapeHtml(actLabel)}">
                                    <button type="button"
                                        class="ov-tri-btn ${state === 'inherited' ? 'is-active-inherited' : ''}"
                                        data-ov-mod="${escapeHtml(modKey)}" data-ov-act="${escapeHtml(actKey)}" data-ov-val="inherited">
                                        موروث
                                    </button>
                                    <button type="button"
                                        class="ov-tri-btn ${state === 'allow' ? 'is-active-allow' : ''}"
                                        data-ov-mod="${escapeHtml(modKey)}" data-ov-act="${escapeHtml(actKey)}" data-ov-val="allow">
                                        سماح
                                    </button>
                                    <button type="button"
                                        class="ov-tri-btn ${state === 'deny' ? 'is-active-deny' : ''}"
                                        data-ov-mod="${escapeHtml(modKey)}" data-ov-act="${escapeHtml(actKey)}" data-ov-val="deny">
                                        منع
                                    </button>
                                </div>
                            </div>
                        `;
                    }).join('');

                    cardsHtml += `
                        <div class="col-xl-6 col-12">
                            <div class="ov-module-card ${modOverrideCount > 0 ? 'has-overrides' : ''}">
                                <div class="ov-module-head">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="ov-module-icon"><i class="fa-solid ${escapeHtml(modIcon)}"></i></span>
                                        <span class="fw-bold small text-dark">${escapeHtml(modLabel)}</span>
                                        ${badgeHtml}
                                    </div>
                                    <div class="ov-bulk-group">
                                        <button type="button" class="ov-bulk-btn ov-bulk-allow" data-ov-bulk-mod="${escapeHtml(modKey)}" data-ov-bulk-val="allow">سماح للكل</button>
                                        <button type="button" class="ov-bulk-btn ov-bulk-deny" data-ov-bulk-mod="${escapeHtml(modKey)}" data-ov-bulk-val="deny">منع الكل</button>
                                        <button type="button" class="ov-bulk-btn ov-bulk-reset" data-ov-bulk-mod="${escapeHtml(modKey)}" data-ov-bulk-val="inherited">موروث</button>
                                    </div>
                                </div>
                                <div class="ov-module-body">
                                    ${actionRowsHtml}
                                </div>
                            </div>
                        </div>
                    `;
                });

                if (cardsHtml === '') {
                    overridesMatrixGrid.innerHTML = `
                        <div class="col-12">
                            <div class="modal-section-card text-center py-4 text-muted small">
                                <i class="fa-solid fa-sliders fs-4 d-block mb-2 opacity-25"></i>
                                ${ovActiveFilter === 'modified'
                                    ? 'لا توجد استثناءات فردية معدّلة حالياً — جميع الصلاحيات موروثة من قوالب الأدوار.'
                                    : 'لا توجد وحدات أو إجراءات مطابقة للبحث.'}
                            </div>
                        </div>
                    `;
                    return;
                }

                overridesMatrixGrid.innerHTML = cardsHtml;
            }

            // Event delegation for 3-State Pills & Bulk Module Quick Actions
            overridesMatrixGrid?.addEventListener('click', e => {
                const triBtn = e.target.closest('.ov-tri-btn');
                if (triBtn) {
                    setOverrideActionState(
                        triBtn.getAttribute('data-ov-mod'),
                        triBtn.getAttribute('data-ov-act'),
                        triBtn.getAttribute('data-ov-val')
                    );
                    return;
                }

                const bulkBtn = e.target.closest('.ov-bulk-btn');
                if (bulkBtn) {
                    setModuleBulkOverride(
                        bulkBtn.getAttribute('data-ov-bulk-mod'),
                        bulkBtn.getAttribute('data-ov-bulk-val')
                    );
                }
            });

            ovSearchInput?.addEventListener('input', () => renderOverridesMatrix());

            ovFilterPills.forEach(pill => {
                pill.addEventListener('click', () => {
                    ovActiveFilter = pill.getAttribute('data-ov-filter') || 'all';
                    ovFilterPills.forEach(p => p.classList.toggle('active', p === pill));
                    renderOverridesMatrix();
                });
            });

            document.getElementById('clearAllOverridesBtn')?.addEventListener('click', () => {
                overrideState.clear();
                syncOverridesHiddenInputs();
                renderOverridesMatrix();
            });

            function syncSelectedRoleHiddenInputs() {
                if (!hiddenRolesContainer) return;
                hiddenRolesContainer.innerHTML = '';
                selectedSupRoleIds.forEach(id => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'role_ids[]';
                    input.value = String(id);
                    hiddenRolesContainer.appendChild(input);
                });
                updateLiveBadges();
            }

            function renderRoleCardHtml(role, isRecommended) {
                const isChecked = selectedSupRoleIds.has(Number(role.id));
                const deptBadge = role.department_id
                    ? `<span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.68rem;">${escapeHtml(role.department_name)}</span>`
                    : `<span class="badge bg-secondary-subtle text-dark rounded-pill" style="font-size: 0.68rem;">قالب عام</span>`;

                return `
                    <div class="col-md-4 col-sm-6">
                        <label class="role-select-card ${isChecked ? 'is-selected' : ''} ${isRecommended ? 'is-recommended' : ''}">
                            <input type="checkbox" class="form-check-input mt-1 sup-smart-role-cb" value="${role.id}" ${isChecked ? 'checked' : ''}>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-bold small text-dark text-truncate">${escapeHtml(role.name)}</div>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    ${deptBadge}
                                    <span class="badge bg-light border text-dark rounded-pill" style="font-size: 0.68rem;">${role.permissions_count} صلاحية</span>
                                </div>
                            </div>
                        </label>
                    </div>
                `;
            }

            function renderSmartRoles(autoAdjustToggle = false) {
                if (!smartRolesContainer) return;
                syncSelectedRoleHiddenInputs();

                const selectedDeptId = supDepartmentSelect?.value ? Number(supDepartmentSelect.value) : null;
                const query = (roleSearchInput?.value || '').trim().toLowerCase();

                const matchesQuery = role => {
                    if (!query) return true;
                    return (role.name || '').toLowerCase().includes(query)
                        || (role.department_name || '').toLowerCase().includes(query)
                        || (role.description || '').toLowerCase().includes(query);
                };

                if (activeRolesList.length === 0) {
                    smartRolesContainer.innerHTML = '<div class="small text-muted py-2">لا توجد قوالب أدوار نشطة حالياً — يمكنك إنشاؤها من تبويب قوالب الأدوار.</div>';
                    return;
                }

                const deptRoles = selectedDeptId
                    ? activeRolesList.filter(r => Number(r.department_id) === selectedDeptId)
                    : [];
                const otherRoles = selectedDeptId
                    ? activeRolesList.filter(r => Number(r.department_id) !== selectedDeptId)
                    : activeRolesList;

                const hasSelectedOtherRole = otherRoles.some(r => selectedSupRoleIds.has(Number(r.id)));

                if (autoAdjustToggle && showOtherToggle) {
                    showOtherToggle.checked = !selectedDeptId || deptRoles.length === 0 || hasSelectedOtherRole;
                }

                const showOther = !selectedDeptId || Boolean(showOtherToggle?.checked) || query !== '';
                const filteredDeptRoles = deptRoles.filter(matchesQuery);
                const filteredOtherRoles = otherRoles.filter(matchesQuery);

                let html = '';

                if (selectedDeptId) {
                    html += `<div class="mb-3">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge bg-success rounded-pill"><i class="fa-solid fa-star ms-1"></i> قوالب القسم المختار</span>
                            <span class="small text-muted">(${filteredDeptRoles.length})</span>
                        </div>`;
                    if (filteredDeptRoles.length > 0) {
                        html += '<div class="row g-2">' + filteredDeptRoles.map(r => renderRoleCardHtml(r, true)).join('') + '</div>';
                    } else {
                        html += '<div class="small text-muted bg-light border rounded-3 p-2">لا توجد قوالب مخصصة لهذا القسم بعد — يمكنك اختيار أي قالب عام أو من قسم آخر بالأسفل.</div>';
                    }
                    html += '</div>';
                }

                if (showOther) {
                    const groupHeading = selectedDeptId ? 'قوالب عامة وأقسام أخرى' : 'جميع قوالب الأدوار النشطة';
                    html += `<div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge bg-secondary-subtle text-dark rounded-pill">${groupHeading}</span>
                            <span class="small text-muted">(${filteredOtherRoles.length})</span>
                        </div>`;
                    if (filteredOtherRoles.length > 0) {
                        html += '<div class="row g-2">' + filteredOtherRoles.map(r => renderRoleCardHtml(r, false)).join('') + '</div>';
                    } else {
                        html += '<div class="small text-muted bg-light border rounded-3 p-2">لا توجد نتائج مطابقة للبحث.</div>';
                    }
                    html += '</div>';
                } else if (otherRoles.length > 0) {
                    html += `<div class="small text-muted">يوجد ${otherRoles.length} قالب عام/آخر مخفي — فعّل خيار «عرض القوالب العامة والأقسام الأخرى» لإظهارها.</div>`;
                }

                smartRolesContainer.innerHTML = html;

                smartRolesContainer.querySelectorAll('.sup-smart-role-cb').forEach(cb => {
                    cb.addEventListener('change', () => {
                        const roleId = Number(cb.value);
                        if (cb.checked) {
                            selectedSupRoleIds.add(roleId);
                        } else {
                            selectedSupRoleIds.delete(roleId);
                        }
                        cb.closest('.role-select-card')?.classList.toggle('is-selected', cb.checked);
                        syncSelectedRoleHiddenInputs();
                    });
                });
            }

            supDepartmentSelect?.addEventListener('change', () => renderSmartRoles(true));
            showOtherToggle?.addEventListener('change', () => renderSmartRoles(false));
            roleSearchInput?.addEventListener('input', () => renderSmartRoles(false));

            // ============================================================
            // 5. ONBOARDING MODE, SELF-MANAGER GUARD & CREATE/EDIT MODAL
            // ============================================================
            function filterManagerSelfOption(excludeUserId) {
                if (!supManagerSelect) return;
                Array.from(supManagerSelect.options).forEach(opt => {
                    const isSelf = excludeUserId !== null && opt.value !== '' && Number(opt.value) === Number(excludeUserId);
                    opt.disabled = isSelf;
                    opt.hidden = isSelf;
                });
            }

            function syncPasswordVisibility(isEdit) {
                const pwdSection = document.getElementById('supPasswordSection');
                const pwdInput = document.getElementById('supPassword');
                const pwdConfirm = document.getElementById('supPasswordConfirm');
                const pwdLabel = document.getElementById('supPasswordLabel');
                const isInstant = document.getElementById('modeInstant')?.checked;

                if (isEdit) {
                    pwdSection.classList.remove('d-none');
                    pwdInput.required = false;
                    pwdConfirm.required = false;
                    pwdLabel.textContent = 'تغيير كلمة المرور (اتركه فارغاً للإبقاء على الحالية)';
                } else if (isInstant) {
                    pwdSection.classList.remove('d-none');
                    pwdInput.required = true;
                    pwdConfirm.required = true;
                    pwdLabel.textContent = 'كلمة المرور للتفعيل الفوري (8 أحرف على الأقل)';
                } else {
                    pwdSection.classList.add('d-none');
                    pwdInput.required = false;
                    pwdConfirm.required = false;
                    pwdInput.value = '';
                    pwdConfirm.value = '';
                }
            }

            document.querySelectorAll('input[name="onboarding_mode"]').forEach(radio => {
                radio.addEventListener('change', () => syncPasswordVisibility(false));
            });

            const supModalEl = document.getElementById('supervisorModal');
            const supForm = document.getElementById('supervisorForm');
            const draftPreviewDrawer = document.getElementById('draftPreviewDrawer');

            document.getElementById('closeDraftPreviewBtn')?.addEventListener('click', () => {
                draftPreviewDrawer?.classList.add('d-none');
            });

            // Guard against hidden required fields when submitting from Tab 2 or Tab 3
            document.getElementById('saveSupervisorBtn')?.addEventListener('click', () => {
                const basicPane = document.querySelector('.sup-modal-pane[data-sup-pane="basic"]');
                if (!basicPane) return;
                const firstInvalid = basicPane.querySelector(':invalid');
                if (firstInvalid) {
                    switchSupervisorModalTab('basic');
                }
            });

            function resetOverridesControls() {
                ovActiveFilter = 'all';
                if (ovSearchInput) ovSearchInput.value = '';
                ovFilterPills.forEach(p => p.classList.toggle('active', p.getAttribute('data-ov-filter') === 'all'));
            }

            const supCustomScopePanel = document.getElementById('supCustomScopePanel');
            const scopeGroups = ['countries', 'tracks', 'categories'];

            function syncCustomScopeVisibility() {
                const activeScope = document.querySelector('.sup-scope-radio:checked')?.value || 'all';
                if (supCustomScopePanel) {
                    supCustomScopePanel.classList.toggle('d-none', activeScope !== 'custom');
                }
            }

            function updateScopeGroupSummary(group) {
                const checkboxes = document.querySelectorAll(`.scope-check-input[data-scope-group="${group}"]`);
                let count = 0;
                checkboxes.forEach(cb => {
                    const row = cb.closest('.scope-check-item');
                    if (row) row.classList.toggle('is-checked', cb.checked);
                    if (cb.checked) count++;
                });
                const badge = document.querySelector(`[data-scope-count="${group}"]`);
                if (badge) {
                    badge.textContent = 'مختار: ' + count;
                    badge.classList.toggle('has-selection', count > 0);
                }
            }

            function resetScopeGroupSearch(group) {
                const searchInput = document.querySelector(`.scope-picker-search[data-scope-search="${group}"]`);
                if (searchInput) searchInput.value = '';
                document.querySelectorAll(`.scope-check-item[data-scope-item="${group}"]`).forEach(item => {
                    item.classList.remove('d-none');
                });
                const noMatch = document.querySelector(`[data-scope-nomatch="${group}"]`);
                if (noMatch) noMatch.classList.add('d-none');
            }

            function setScopeCheckboxes(group, ids) {
                const set = new Set((ids || []).map(v => String(v)));
                document.querySelectorAll(`.scope-check-input[data-scope-group="${group}"]`).forEach(cb => {
                    cb.checked = set.has(String(cb.value));
                });
                resetScopeGroupSearch(group);
                updateScopeGroupSummary(group);
            }

            document.querySelectorAll('.scope-check-input').forEach(cb => {
                cb.addEventListener('change', () => {
                    const group = cb.getAttribute('data-scope-group');
                    if (group) updateScopeGroupSummary(group);
                });
            });

            document.querySelectorAll('.scope-picker-search').forEach(input => {
                input.addEventListener('input', () => {
                    const group = input.getAttribute('data-scope-search');
                    const term = input.value.trim().toLowerCase();
                    let visibleCount = 0;
                    document.querySelectorAll(`.scope-check-item[data-scope-item="${group}"]`).forEach(item => {
                        const haystack = (item.getAttribute('data-search-text') || '').toLowerCase();
                        const matches = term === '' || haystack.includes(term);
                        item.classList.toggle('d-none', !matches);
                        if (matches) visibleCount++;
                    });
                    const noMatch = document.querySelector(`[data-scope-nomatch="${group}"]`);
                    if (noMatch) noMatch.classList.toggle('d-none', visibleCount > 0);
                });
            });

            document.querySelectorAll('[data-scope-select-all]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const group = btn.getAttribute('data-scope-select-all');
                    document.querySelectorAll(`.scope-check-item[data-scope-item="${group}"]:not(.d-none) .scope-check-input`).forEach(cb => {
                        cb.checked = true;
                    });
                    updateScopeGroupSummary(group);
                });
            });

            document.querySelectorAll('[data-scope-clear]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const group = btn.getAttribute('data-scope-clear');
                    document.querySelectorAll(`.scope-check-input[data-scope-group="${group}"]`).forEach(cb => {
                        cb.checked = false;
                    });
                    updateScopeGroupSummary(group);
                });
            });

            document.querySelectorAll('.sup-scope-radio').forEach(radio => {
                radio.addEventListener('change', syncCustomScopeVisibility);
            });

            function setSupScopeValue(scopeVal, scopeCfg = null) {
                const target = document.getElementById('supScope_' + (scopeVal || 'all')) || document.getElementById('supScope_all');
                if (target) target.checked = true;
                setScopeCheckboxes('countries', scopeCfg?.country_ids || []);
                setScopeCheckboxes('tracks', scopeCfg?.track_ids || []);
                setScopeCheckboxes('categories', scopeCfg?.teacher_category_ids || []);
                syncCustomScopeVisibility();
            }

            function openCreateSupervisorModal() {
                supForm.reset();
                supForm.action = storeSupUrl;
                document.getElementById('supFormMethod').value = 'POST';
                document.getElementById('supervisorModalTitle').textContent = 'إضافة مشرف جديد';
                document.getElementById('supervisorModalSubtitle').textContent = 'إعداد الحساب، قوالب الأدوار، والاستثناءات الفردية';
                document.getElementById('onboardingModeSection').classList.remove('d-none');
                document.getElementById('modeInvite').checked = true;
                setSupScopeValue('all');
                selectedSupRoleIds.clear();
                overrideState.clear();
                resetOverridesControls();
                if (roleSearchInput) roleSearchInput.value = '';
                filterManagerSelfOption(null);
                document.querySelectorAll('.sup-hidden-field').forEach(cb => cb.checked = false);
                draftPreviewDrawer?.classList.add('d-none');
                syncPasswordVisibility(false);
                syncOverridesHiddenInputs();
                renderSmartRoles(true);
                renderOverridesMatrix();
                switchSupervisorModalTab('basic');
                bootstrap.Modal.getOrCreateInstance(supModalEl).show();
            }

            document.getElementById('openCreateSupervisorBtn')?.addEventListener('click', openCreateSupervisorModal);
            document.getElementById('openCreateSupervisorHeroBtn')?.addEventListener('click', openCreateSupervisorModal);

            document.addEventListener('click', (e) => {
                const btn = e.target.closest('.btn-edit-sup');
                if (!btn) return;
                const supId = String(btn.getAttribute('data-supervisor-id'));
                const data = supervisorsMap[supId];
                if (!data) return;

                supForm.reset();
                supForm.action = data.update_url;
                document.getElementById('supFormMethod').value = 'PUT';
                document.getElementById('supervisorModalTitle').textContent = 'تعديل المشرف: ' + data.name;
                document.getElementById('supervisorModalSubtitle').textContent = data.email || '';
                document.getElementById('onboardingModeSection').classList.add('d-none');

                document.getElementById('supName').value = data.name || '';
                document.getElementById('supEmail').value = data.email || '';
                document.getElementById('supPhone').value = data.phone || '';
                document.getElementById('supDepartment').value = data.department_id || '';
                filterManagerSelfOption(data.user_id);
                document.getElementById('supManager').value = data.manager_id || '';
                setSupScopeValue(data.default_scope || 'all', data.scope_config || {});

                selectedSupRoleIds.clear();
                (data.role_ids || []).forEach(id => selectedSupRoleIds.add(Number(id)));
                if (roleSearchInput) roleSearchInput.value = '';

                document.querySelectorAll('.sup-hidden-field').forEach(cb => {
                    cb.checked = (data.hidden_fields || []).includes(cb.value);
                });

                overrideState.clear();
                (data.overrides || []).forEach(ov => {
                    if (ov.module && ov.action && (ov.effect === 'allow' || ov.effect === 'deny')) {
                        overrideState.set(`${ov.module}.${ov.action}`, ov.effect);
                    }
                });
                resetOverridesControls();
                draftPreviewDrawer?.classList.add('d-none');
                syncPasswordVisibility(true);
                syncOverridesHiddenInputs();
                renderSmartRoles(true);
                renderOverridesMatrix();
                switchSupervisorModalTab('basic');
                bootstrap.Modal.getOrCreateInstance(supModalEl).show();
            });

            // ============================================================
            // 6. LIVE EFFECTIVE PERMISSIONS PREVIEW
            // ============================================================
            function renderEffectiveHtml(payload) {
                const eff = payload.effective;
                const labels = payload.labels;
                const grouped = {};

                (eff.granted_list || []).forEach(item => {
                    if (!grouped[item.module]) grouped[item.module] = [];
                    grouped[item.module].push(item);
                });

                let html = `<div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge bg-success rounded-pill px-3 py-2">صلاحيات مفعّلة: ${eff.summary.granted_count}</span>
                    <span class="badge bg-danger rounded-pill px-3 py-2">استثناءات منع صريح: ${eff.summary.denied_count}</span>
                    <span class="badge bg-warning text-dark rounded-pill px-3 py-2">حقول حساسة مخفية: ${eff.summary.hidden_fields_count}</span>
                </div>`;

                const modKeys = Object.keys(grouped);
                if (modKeys.length === 0) {
                    html += '<p class="text-muted small mb-2">لا توجد أي صلاحيات مفعّلة (المنع الافتراضي).</p>';
                } else {
                    html += '<div class="row g-2 mb-3">';
                    modKeys.forEach(mod => {
                        const modTitle = labels.modules[mod] || mod;
                        const pills = grouped[mod].map(item => {
                            const actLabel = labels.actions[item.action] || item.action;
                            const badgeCls = item.source === 'override' ? 'bg-primary-subtle text-primary' : 'bg-success-subtle text-success';
                            return `<span class="badge ${badgeCls} rounded-pill me-1 mb-1">${escapeHtml(actLabel)}</span>`;
                        }).join('');
                        html += `<div class="col-md-6"><div class="border rounded-3 p-2 bg-white h-100"><div class="fw-bold small mb-1">${escapeHtml(modTitle)}</div><div>${pills}</div></div></div>`;
                    });
                    html += '</div>';
                }

                if ((eff.denied_overrides || []).length > 0) {
                    const deniedBadges = eff.denied_overrides.map(d => {
                        const m = labels.modules[d.module] || d.module;
                        const a = labels.actions[d.action] || d.action;
                        return `<span class="badge bg-danger-subtle text-danger rounded-pill me-1 mb-1">${escapeHtml(m)}: ${escapeHtml(a)}</span>`;
                    }).join('');
                    html += `<div class="mb-2"><strong class="small text-danger d-block mb-1">صلاحيات ممنوعة صراحةً (Deny):</strong>${deniedBadges}</div>`;
                }

                if ((eff.hidden_fields || []).length > 0) {
                    const hiddenBadges = eff.hidden_fields.map(f =>
                        `<span class="badge bg-warning-subtle text-dark rounded-pill me-1 mb-1">${escapeHtml(labels.sensitive_fields[f] || f)}</span>`
                    ).join('');
                    html += `<div><strong class="small text-dark d-block mb-1">الحقول المخفية (الأكثر تقييداً):</strong>${hiddenBadges}</div>`;
                }

                return html;
            }

            async function fetchPreview(bodyPayload) {
                const res = await fetch(previewUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify(bodyPayload)
                });
                return res.json();
            }

            document.getElementById('runLivePreviewBtn')?.addEventListener('click', async () => {
                const out = document.getElementById('livePreviewOutput');
                draftPreviewDrawer?.classList.remove('d-none');
                if (supModalBody) supModalBody.scrollTop = 0;
                out.innerHTML = '<span class="text-muted"><i class="fa-solid fa-spinner fa-spin ms-1"></i> جاري حساب الصلاحيات الفعلية...</span>';

                const roleIds = Array.from(selectedSupRoleIds);
                const hiddenFields = Array.from(document.querySelectorAll('.sup-hidden-field:checked')).map(cb => cb.value);
                const overrides = getOverridesArrayForPreview();

                try {
                    const data = await fetchPreview({ role_ids: roleIds, hidden_fields: hiddenFields, overrides });
                    out.innerHTML = renderEffectiveHtml(data);
                } catch (_) {
                    out.innerHTML = '<span class="text-danger">تعذر تحميل المعاينة.</span>';
                }
            });

            const quickPreviewModalEl = document.getElementById('previewPermissionsModal');
            document.addEventListener('click', async (e) => {
                const btn = e.target.closest('.btn-preview-sup');
                if (!btn) return;
                const supId = Number(btn.getAttribute('data-supervisor-id'));
                const supName = btn.getAttribute('data-supervisor-name') || '';
                document.getElementById('effectivePreviewTitle').textContent = 'الصلاحيات الفعلية — ' + supName;
                const bodyEl = document.getElementById('effectivePreviewBody');
                bodyEl.innerHTML = '<div class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin ms-1"></i> جاري تحميل الصلاحيات...</div>';
                bootstrap.Modal.getOrCreateInstance(quickPreviewModalEl).show();

                try {
                    const data = await fetchPreview({ supervisor_id: supId });
                    bodyEl.innerHTML = renderEffectiveHtml(data);
                } catch (_) {
                    bodyEl.innerHTML = '<div class="alert alert-danger mb-0">تعذر تحميل الصلاحيات الفعلية.</div>';
                }
            });

            // ============================================================
            // 7. DEPARTMENT MODAL HANDLERS
            // ============================================================
            const deptModalEl = document.getElementById('departmentModal');
            const deptForm = document.getElementById('departmentForm');
            document.getElementById('openCreateDepartmentBtn')?.addEventListener('click', () => {
                deptForm.reset();
                deptForm.action = storeDeptUrl;
                document.getElementById('deptFormMethod').value = 'POST';
                document.getElementById('departmentModalTitle').textContent = 'إضافة قسم جديد';
                bootstrap.Modal.getOrCreateInstance(deptModalEl).show();
            });

            document.querySelectorAll('.btn-edit-dept').forEach(btn => {
                btn.addEventListener('click', () => {
                    const data = departmentsMap[String(btn.getAttribute('data-dept-id'))];
                    if (!data) return;
                    deptForm.reset();
                    deptForm.action = data.update_url;
                    document.getElementById('deptFormMethod').value = 'PUT';
                    document.getElementById('departmentModalTitle').textContent = 'تعديل القسم: ' + data.name;
                    document.getElementById('deptName').value = data.name || '';
                    document.getElementById('deptDesc').value = data.description || '';
                    document.getElementById('deptManager').value = data.manager_id || '';
                    bootstrap.Modal.getOrCreateInstance(deptModalEl).show();
                });
            });

            // ============================================================
            // 8. ROLE MODAL HANDLERS + PERMISSIONS MATRIX COUNTER & SEARCH
            // ============================================================
            const roleModalEl = document.getElementById('roleModal');
            const roleForm = document.getElementById('roleForm');
            const roleSelectedPermsCount = document.getElementById('roleSelectedPermsCount');
            const roleMatrixSearch = document.getElementById('roleMatrixSearch');

            function updateRolePermsCounter() {
                if (!roleSelectedPermsCount) return;
                roleSelectedPermsCount.textContent = String(document.querySelectorAll('.role-perm-cb:checked').length);
            }

            document.querySelectorAll('.role-perm-cb').forEach(cb => {
                cb.addEventListener('change', updateRolePermsCounter);
            });

            roleMatrixSearch?.addEventListener('input', () => {
                const q = (roleMatrixSearch.value || '').trim().toLowerCase();
                document.querySelectorAll('.role-matrix-col').forEach(col => {
                    const hay = col.getAttribute('data-module-search') || '';
                    col.classList.toggle('d-none', q !== '' && !hay.includes(q));
                });
            });

            document.getElementById('openCreateRoleBtn')?.addEventListener('click', () => {
                roleForm.reset();
                roleForm.action = storeRoleUrl;
                document.getElementById('roleFormMethod').value = 'POST';
                document.getElementById('roleModalTitle').textContent = 'إنشاء قالب دور جديد';
                const defaultScopeRadio = document.getElementById('roleScope_all');
                if (defaultScopeRadio) defaultScopeRadio.checked = true;
                document.querySelectorAll('.role-perm-cb, .role-hidden-field').forEach(cb => cb.checked = false);
                if (roleMatrixSearch) {
                    roleMatrixSearch.value = '';
                    document.querySelectorAll('.role-matrix-col').forEach(col => col.classList.remove('d-none'));
                }
                updateRolePermsCounter();
                bootstrap.Modal.getOrCreateInstance(roleModalEl).show();
            });

            document.querySelectorAll('.btn-edit-role').forEach(btn => {
                btn.addEventListener('click', () => {
                    const data = rolesMap[String(btn.getAttribute('data-role-id'))];
                    if (!data) return;

                    roleForm.reset();
                    roleForm.action = data.update_url;
                    document.getElementById('roleFormMethod').value = 'PUT';
                    document.getElementById('roleModalTitle').textContent = 'تعديل قالب الدور: ' + data.name;
                    document.getElementById('roleName').value = data.name || '';
                    document.getElementById('roleDesc').value = data.description || '';
                    document.getElementById('roleDepartment').value = data.department_id || '';

                    const scopeRadio = document.getElementById('roleScope_' + (data.default_scope || 'all'));
                    if (scopeRadio) scopeRadio.checked = true;

                    document.querySelectorAll('.role-hidden-field').forEach(cb => {
                        cb.checked = (data.hidden_fields || []).includes(cb.value);
                    });
                    document.querySelectorAll('.role-perm-cb').forEach(cb => {
                        cb.checked = (data.permissions || []).includes(cb.value);
                    });

                    if (roleMatrixSearch) {
                        roleMatrixSearch.value = '';
                        document.querySelectorAll('.role-matrix-col').forEach(col => col.classList.remove('d-none'));
                    }
                    updateRolePermsCounter();
                    bootstrap.Modal.getOrCreateInstance(roleModalEl).show();
                });
            });

            document.querySelectorAll('.toggle-module-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const mod = btn.getAttribute('data-module');
                    const boxes = Array.from(document.querySelectorAll(`.role-perm-cb[data-module="${mod}"]`));
                    const allChecked = boxes.every(b => b.checked);
                    boxes.forEach(b => b.checked = !allChecked);
                    updateRolePermsCounter();
                });
            });

            document.getElementById('selectAllPermsBtn')?.addEventListener('click', () => {
                document.querySelectorAll('.role-perm-cb').forEach(cb => cb.checked = true);
                updateRolePermsCounter();
            });

            document.getElementById('clearAllPermsBtn')?.addEventListener('click', () => {
                document.querySelectorAll('.role-perm-cb').forEach(cb => cb.checked = false);
                updateRolePermsCounter();
            });
        })();
    </script>
@endsection
