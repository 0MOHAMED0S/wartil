<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description"
        content="قدّم طلبك للانضمام إلى الكادر التعليمي في منصة ورتل لتعليم القرآن الكريم بالسند المتصل.">
    <title>انضم للكادر التعليمي - ورتل</title>
    <link rel="icon" href="{{ asset('images/mainlogo.png') }}" type="image/png">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --primary-dark: #2d8a74;
            --primary-main: var(--primary-dark);
            --primary-deep: #1e4d42;
            --primary-medium: #4fb299;
            --primary-light: #f0f9f7;
            --gold-main: #d4a753;
            --gold-dark: #b3893f;
            --gold-light: #fdf5e6;

            --bg-body: #f8fbfa;
            --text-main: #1e4d42;
            --text-muted: #5c7d75;
            --border-soft: rgba(45, 138, 116, 0.14);
            --shadow-soft: 0 12px 32px rgba(30, 77, 66, 0.06);
            --shadow-card: 0 20px 55px rgba(30, 77, 66, 0.08);
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html,
        body {
            font-family: 'Cairo', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            overflow-x: hidden;
            width: 100%;
            -webkit-font-smoothing: antialiased;
            line-height: 1.7;
        }

        /* =========================================
           1. NAVBAR
           ========================================= */
        .navbar {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 12px 0;
            border-bottom: 1px solid rgba(30, 77, 66, 0.07);
            z-index: 1030;
            box-shadow: 0 6px 24px rgba(30, 77, 66, 0.04);
        }

        .navbar-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .navbar-brand img {
            width: 46px;
            height: 46px;
            object-fit: contain;
        }

        .navbar-brand-text {
            font-weight: 900;
            font-size: 1.3rem;
            color: var(--primary-deep);
        }

        .back-link {
            text-decoration: none;
            color: var(--primary-deep);
            background: var(--primary-light);
            border: 1px solid var(--border-soft);
            padding: 8px 18px;
            min-height: 44px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.92rem;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-link:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            color: #ffffff;
            transform: translateY(-2px);
        }

        /* =========================================
           2. HERO PAGE HEADER
           ========================================= */
        .page-header {
            padding: 118px 0 54px;
            text-align: center;
            background: radial-gradient(circle at 15% 20%, rgba(79, 178, 153, 0.14) 0%, transparent 45%),
                radial-gradient(circle at 85% 80%, rgba(212, 167, 83, 0.16) 0%, transparent 45%),
                linear-gradient(180deg, var(--primary-light) 0%, var(--bg-body) 100%);
            position: relative;
        }

        .open-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 7px 18px;
            border-radius: 50px;
            background: #ffffff;
            border: 1px solid rgba(45, 138, 116, 0.22);
            box-shadow: 0 8px 20px rgba(30, 77, 66, 0.06);
            font-weight: 800;
            font-size: 0.88rem;
            color: var(--primary-dark);
            margin-bottom: 18px;
        }

        .pulse-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #16a34a;
            box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.55);
            animation: statusPulse 2s infinite;
        }

        @keyframes statusPulse {
            0% {
                box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.55);
            }
            70% {
                box-shadow: 0 0 0 9px rgba(22, 163, 74, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(22, 163, 74, 0);
            }
        }

        .page-title {
            font-size: clamp(1.85rem, 3.8vw, 2.75rem);
            font-weight: 900;
            color: var(--primary-deep);
            line-height: 1.3;
            margin-bottom: 12px;
        }

        .page-subtitle {
            color: var(--text-muted);
            max-width: 660px;
            margin: 0 auto 24px;
            font-size: clamp(0.95rem, 1.4vw, 1.08rem);
            line-height: 1.85;
        }

        .step-pills-bar {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }

        .step-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 14px;
            border-radius: 50px;
            background: rgba(255, 255, 255, 0.85);
            border: 1px solid var(--border-soft);
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--primary-deep);
        }

        .step-pill-num {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: var(--gold-light);
            color: var(--gold-dark);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.76rem;
            font-weight: 900;
        }

        /* =========================================
           3. STICKY SIDEBAR
           ========================================= */
        .main-content-wrap {
            padding: 20px 0 88px;
        }

        .sticky-sidebar {
            position: sticky;
            top: 96px;
            z-index: 10;
        }

        .sidebar-heading {
            font-size: 1.2rem;
            font-weight: 900;
            color: var(--primary-deep);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .sidebar-heading i {
            color: var(--gold-main);
        }

        .side-feature-card {
            background: #ffffff;
            padding: 18px;
            border-radius: 18px;
            margin-bottom: 12px;
            border: 1px solid var(--border-soft);
            box-shadow: 0 6px 18px rgba(30, 77, 66, 0.04);
            transition: all 0.25s ease;
            display: flex;
            align-items: flex-start;
            gap: 14px;
        }

        .side-feature-card:hover {
            transform: translateX(-4px);
            border-color: rgba(212, 167, 83, 0.55);
            box-shadow: 0 12px 24px rgba(30, 77, 66, 0.08);
        }

        .side-icon {
            width: 46px;
            height: 46px;
            background: var(--primary-light);
            color: var(--primary-dark);
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        .side-content h6 {
            margin: 0 0 4px;
            font-weight: 800;
            color: var(--primary-deep);
            font-size: 0.96rem;
        }

        .side-content p {
            margin: 0;
            font-size: 0.83rem;
            color: var(--text-muted);
            line-height: 1.55;
        }

        .conditions-box {
            background: linear-gradient(180deg, var(--gold-light) 0%, #fffaf0 100%);
            border: 1.5px dashed var(--gold-main);
            border-radius: 20px;
            padding: 22px 20px;
            margin-top: 20px;
        }

        .condition-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .condition-list li {
            position: relative;
            padding-right: 26px;
            margin-bottom: 10px;
            font-weight: 700;
            font-size: 0.88rem;
            color: var(--primary-deep);
            line-height: 1.55;
        }

        .condition-list li:last-child {
            margin-bottom: 0;
        }

        .condition-list li::before {
            content: '\f058';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            right: 0;
            top: 2px;
            color: var(--gold-dark);
            font-size: 0.95rem;
        }

        /* =========================================
           4. STRUCTURED APPLICATION FORM CARD
           ========================================= */
        .reg-card {
            background: #ffffff;
            border-radius: 28px;
            padding: 36px 34px;
            box-shadow: var(--shadow-card);
            border: 1px solid var(--border-soft);
        }

        .form-section-block {
            padding-bottom: 28px;
            margin-bottom: 28px;
            border-bottom: 1px dashed rgba(45, 138, 116, 0.18);
        }

        .form-section-block:last-of-type {
            padding-bottom: 0;
            margin-bottom: 16px;
            border-bottom: none;
        }

        .section-header-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 22px;
        }

        .section-step-badge {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary-dark), var(--primary-deep));
            color: #ffffff;
            font-weight: 900;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 6px 14px rgba(45, 138, 116, 0.22);
        }

        .section-title-text {
            margin: 0;
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--primary-deep);
        }

        .section-desc-text {
            margin: 0;
            font-size: 0.83rem;
            color: var(--text-muted);
        }

        /* Profile Photo Uploader */
        .profile-photo-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 26px;
            padding: 20px;
            background: var(--primary-light);
            border: 1px solid rgba(45, 138, 116, 0.15);
            border-radius: 20px;
        }

        .profile-photo-section.has-error {
            border-color: #dc2626;
            background: #fef2f2;
        }

        .profile-photo-wrapper {
            position: relative;
            width: 124px;
            height: 124px;
            margin-bottom: 12px;
        }

        .photo-preview-container {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 3px solid var(--gold-main);
            background: #ffffff;
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            box-shadow: 0 10px 24px rgba(30, 77, 66, 0.12);
        }

        .photo-preview-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center top;
            display: none;
        }

        .photo-preview-container i {
            font-size: 2.8rem;
            color: #b7ccc7;
        }

        .upload-photo-btn {
            position: absolute;
            bottom: 2px;
            left: 2px;
            background: var(--primary-dark);
            color: #ffffff;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            border: 3px solid #ffffff;
            transition: all 0.25s ease;
            box-shadow: 0 6px 14px rgba(30, 77, 66, 0.22);
        }

        .upload-photo-btn:hover {
            background: var(--gold-main);
            transform: scale(1.06);
        }

        /* Form Inputs */
        .field-label {
            font-weight: 700;
            font-size: 0.88rem;
            color: var(--primary-deep);
            margin-bottom: 6px;
            display: block;
        }

        .req-star {
            color: #dc2626;
            margin-right: 3px;
        }

        .form-control,
        .form-select {
            border-radius: 14px;
            border: 1.5px solid #dce8e5;
            background-color: #fbfdfd;
            min-height: 48px;
            padding: 10px 16px;
            font-size: 0.94rem;
            color: var(--primary-deep);
            transition: all 0.22s ease;
        }

        .form-control:focus,
        .form-select:focus {
            background-color: #ffffff;
            border-color: var(--primary-dark);
            box-shadow: 0 0 0 4px rgba(45, 138, 116, 0.12);
        }

        .form-control.is-invalid,
        .form-select.is-invalid {
            border-color: #dc2626;
            background-color: #fffafa;
        }

        .field-error-text {
            color: #dc2626;
            font-size: 0.82rem;
            font-weight: 700;
            margin-top: 6px;
            display: none;
        }

        .field-error-text.show {
            display: block;
        }

        /* Track Selection Cards */
        .selection-group-box {
            padding: 14px;
            border-radius: 18px;
            border: 1.5px solid transparent;
            background: #f9fcfb;
            transition: border-color 0.22s ease;
        }

        .selection-group-box.has-error {
            border-color: #dc2626;
            background: #fffafa;
        }

        .track-card-option {
            border: 1.5px solid #dce8e5;
            background: #ffffff;
            padding: 14px 12px;
            border-radius: 14px;
            cursor: pointer;
            transition: all 0.22s ease;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            height: 100%;
            min-height: 54px;
            user-select: none;
        }

        .track-card-option:hover {
            border-color: var(--primary-medium);
            background: var(--primary-light);
        }

        .track-check-indicator {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            border: 2px solid #cbd9d5;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            color: transparent;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }

        .track-checkbox:checked + .track-card-label .track-card-option {
            border-color: var(--primary-dark);
            background: var(--primary-light);
            box-shadow: 0 6px 16px rgba(45, 138, 116, 0.12);
        }

        .track-checkbox:checked + .track-card-label .track-check-indicator {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            color: #ffffff;
        }

        /* Language Selection Pills */
        .lang-pill-option {
            border: 1.5px solid #dce8e5;
            background: #ffffff;
            padding: 10px 12px;
            border-radius: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--text-main);
            min-height: 44px;
            transition: all 0.2s ease;
            user-select: none;
        }

        .lang-pill-option:hover {
            border-color: var(--gold-main);
            background: var(--gold-light);
        }

        .lang-checkbox:checked + .lang-pill-label .lang-pill-option {
            border-color: var(--gold-main);
            background: var(--gold-light);
            color: var(--primary-deep);
            box-shadow: 0 4px 12px rgba(212, 167, 83, 0.18);
        }

        .lang-checkbox:checked + .lang-pill-label .lang-pill-option i {
            color: var(--gold-dark);
        }

        /* Interactive Drag & Drop PDF Zone */
        .file-upload-box {
            border: 2px dashed #c7dbd6;
            border-radius: 18px;
            padding: 28px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.25s ease;
            background: #fbfdfd;
            display: block;
        }

        .file-upload-box:hover,
        .file-upload-box.drag-over {
            border-color: var(--primary-dark);
            background: var(--primary-light);
        }

        .file-upload-box.active {
            border-color: var(--primary-dark);
            border-style: solid;
            background: #ecfdf5;
        }

        .file-upload-box.has-error {
            border-color: #dc2626;
            background: #fef2f2;
        }

        .file-icon-circle {
            width: 58px;
            height: 58px;
            border-radius: 16px;
            background: var(--primary-light);
            color: var(--primary-dark);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.55rem;
            margin-bottom: 12px;
            transition: all 0.25s ease;
        }

        .file-upload-box.active .file-icon-circle {
            background: #dcfce7;
            color: #15803d;
        }

        .file-text {
            font-weight: 800;
            color: var(--primary-deep);
            display: block;
            font-size: 0.98rem;
            word-break: break-word;
        }

        .file-sub {
            font-size: 0.83rem;
            color: var(--text-muted);
            display: block;
            margin-top: 4px;
        }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            min-height: 56px;
            border: none;
            padding: 14px 28px;
            border-radius: 16px;
            font-weight: 800;
            font-size: 1.08rem;
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-deep) 100%);
            color: #ffffff;
            box-shadow: 0 12px 26px rgba(45, 138, 116, 0.26);
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-submit:hover:not(:disabled) {
            background: linear-gradient(135deg, var(--gold-main) 0%, var(--gold-dark) 100%);
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(212, 167, 83, 0.36);
        }

        .btn-submit:disabled {
            opacity: 0.72;
            cursor: not-allowed;
            transform: none;
        }

        /* =========================================
           5. CELEBRATORY SUCCESS MODAL
           ========================================= */
        .success-modal-content {
            border: none;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 30px 70px rgba(30, 77, 66, 0.25);
        }

        .success-modal-banner {
            height: 8px;
            background: linear-gradient(90deg, var(--primary-dark), var(--gold-main), var(--primary-medium));
        }

        .success-checkmark-circle {
            width: 88px;
            height: 88px;
            border-radius: 50%;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-medium) 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            box-shadow: 0 14px 30px rgba(45, 138, 116, 0.3);
            animation: popInCheck 0.55s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        @keyframes popInCheck {
            0% {
                transform: scale(0.4);
                opacity: 0;
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        }

        .ref-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 18px;
            border-radius: 50px;
            background: var(--gold-light);
            border: 1px solid rgba(212, 167, 83, 0.5);
            color: var(--gold-dark);
            font-weight: 900;
            font-size: 0.92rem;
            margin-bottom: 16px;
        }

        .btn-modal-home {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-deep) 100%);
            color: #ffffff !important;
            padding: 13px 32px;
            min-height: 50px;
            border-radius: 50px;
            font-weight: 800;
            font-size: 1rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            box-shadow: 0 12px 26px rgba(45, 138, 116, 0.25);
            transition: all 0.25s ease;
        }

        .btn-modal-home:hover {
            background: linear-gradient(135deg, var(--gold-main) 0%, var(--gold-dark) 100%);
            transform: translateY(-2px);
        }

        /* =========================================
           6. FOOTER
           ========================================= */
        footer {
            background: linear-gradient(180deg, #12332b 0%, #0d2620 100%);
            color: #ecf0f1;
            padding: 70px 0 28px;
            font-size: 0.94rem;
        }

        .footer-logo {
            height: 60px;
            width: auto;
            margin-bottom: 16px;
        }

        .footer-desc {
            color: #c4d6d1;
            margin-bottom: 22px;
            line-height: 1.85;
            max-width: 95%;
        }

        .footer-title {
            color: var(--gold-main);
            font-weight: 800;
            margin-bottom: 20px;
            font-size: 1.06rem;
            position: relative;
            padding-bottom: 10px;
        }

        .footer-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 36px;
            height: 3px;
            background: var(--gold-main);
            border-radius: 3px;
        }

        .footer-links {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-links li {
            margin-bottom: 10px;
        }

        .footer-links a {
            text-decoration: none;
            color: #d6e4e0;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .footer-links a:hover {
            color: var(--gold-main);
            transform: translateX(-4px);
        }

        .footer-links a i {
            font-size: 0.74rem;
            color: var(--gold-main);
        }

        .social-icons {
            display: flex;
            gap: 10px;
        }

        .social-icons a {
            width: 44px;
            height: 44px;
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            border-radius: 50%;
            transition: 0.25s ease;
            font-size: 1.05rem;
            text-decoration: none;
        }

        .social-icons a:hover {
            background: var(--gold-main);
            transform: translateY(-3px);
        }

        .newsletter-form {
            position: relative;
        }

        .newsletter-form input {
            width: 100%;
            min-height: 46px;
            padding: 10px 18px 10px 52px;
            border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            font-size: 0.9rem;
        }

        .newsletter-form input::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .newsletter-form input:focus {
            outline: none;
            border-color: var(--gold-main);
            background: rgba(255, 255, 255, 0.14);
        }

        .newsletter-form button {
            position: absolute;
            top: 3px;
            left: 3px;
            height: 40px;
            width: 40px;
            border-radius: 50%;
            border: none;
            background: var(--gold-main);
            color: #ffffff;
            display: flex;
            justify-content: center;
            align-items: center;
            transition: 0.25s ease;
        }

        .newsletter-form button:hover {
            background: #ffffff;
            color: var(--gold-dark);
        }

        .footer-bottom {
            margin-top: 48px;
            padding-top: 22px;
            border-top: 1px solid rgba(255, 255, 255, 0.12);
            color: #9cb5ae;
            font-size: 0.88rem;
        }

        /* =========================================
           7. RESPONSIVE POLISH
           ========================================= */
        @media (max-width: 991.98px) {
            .page-header {
                padding: 102px 0 40px;
            }

            .sticky-sidebar {
                position: relative;
                top: 0;
                margin-bottom: 28px;
            }

            .reg-card {
                padding: 26px 20px;
                border-radius: 22px;
            }
        }

        @media (max-width: 575.98px) {
            .navbar-brand-text {
                font-size: 1.12rem;
            }

            .back-link {
                padding: 7px 14px;
                font-size: 0.84rem;
            }

            .reg-card {
                padding: 22px 15px;
            }

            .section-step-badge {
                width: 34px;
                height: 34px;
                font-size: 0.92rem;
            }
        }
    </style>
</head>

<body>
    {{-- =========================================
         NAVBAR
         ========================================= --}}
    <nav class="navbar fixed-top">
        <div class="container">
            <a class="navbar-brand" href="{{ route('welcome') }}" aria-label="ورتل - الصفحة الرئيسية">
                <img src="{{ asset('images/mainlogo.png') }}" alt="شعار ورتل">
                <span class="navbar-brand-text">ورتل</span>
            </a>

            <a href="{{ route('welcome') }}" class="back-link">
                <span>العودة للرئيسية</span>
                <i class="fa-solid fa-arrow-left"></i>
            </a>
        </div>
    </nav>

    {{-- =========================================
         HERO HEADER
         ========================================= --}}
    <section class="page-header">
        <div class="container">
            <div class="open-status-badge">
                <span class="pulse-dot" aria-hidden="true"></span>
                <span>التقديم مفتوح الآن</span>
            </div>

            <h1 class="page-title">كن شريكاً في تبليغ رسالة القرآن الكريم</h1>
            <p class="page-subtitle">
                انضم إلى نخبة من المعلمين والمعلمات المجازين حول العالم، وساهم في تعليم كتاب الله عبر منصة ورتل
                التفاعلية بمرونة كاملة وعائد مجزٍ.
            </p>

            <div class="step-pills-bar">
                <span class="step-pill"><span class="step-pill-num">1</span> البيانات الشخصية</span>
                <span class="step-pill"><span class="step-pill-num">2</span> الخلفية العلمية والمسارات</span>
                <span class="step-pill"><span class="step-pill-num">3</span> الخبرة والتقنية</span>
                <span class="step-pill"><span class="step-pill-num">4</span> المرفقات والشهادات</span>
            </div>
        </div>
    </section>

    {{-- =========================================
         MAIN CONTENT
         ========================================= --}}
    <main class="main-content-wrap">
        <div class="container">
            <div class="row g-4 g-lg-5 align-items-start">

                {{-- Sticky Benefits & Conditions Sidebar --}}
                <div class="col-lg-4">
                    <div class="sticky-sidebar">
                        <h4 class="sidebar-heading">
                            <i class="fa-solid fa-sparkles"></i>
                            <span>لماذا تنضم لكادر ورتل؟</span>
                        </h4>

                        <div class="side-feature-card">
                            <div class="side-icon"><i class="fa-solid fa-clock"></i></div>
                            <div class="side-content">
                                <h6>مرونة كاملة في المواعيد</h6>
                                <p>اختر الأوقات التي تناسبك وأدر جدولك وحصصك اليومية بكل سهولة.</p>
                            </div>
                        </div>

                        <div class="side-feature-card">
                            <div class="side-icon"><i class="fa-solid fa-hand-holding-dollar"></i></div>
                            <div class="side-content">
                                <h6>عائد مادي مجزٍ ومنتظم</h6>
                                <p>نظام تسعير عادل يقدّر خبرتك ومؤهلاتك مع محفظة إلكترونية وسحب مرن.</p>
                            </div>
                        </div>

                        <div class="side-feature-card">
                            <div class="side-icon"><i class="fa-solid fa-laptop-code"></i></div>
                            <div class="side-content">
                                <h6>بيئة تعليمية متطورة</h6>
                                <p>تطبيق احترافي للمعلمين بجودة صوت وفيديو عالية وأدوات متابعة ذكية.</p>
                            </div>
                        </div>

                        <div class="side-feature-card">
                            <div class="side-icon"><i class="fa-solid fa-earth-americas"></i></div>
                            <div class="side-content">
                                <h6>أثر قرآني مستدام</h6>
                                <p>شارك في رحلة حفظ وتلاوة طلاب القرآن الكريم من مختلف دول العالم.</p>
                            </div>
                        </div>

                        <div class="conditions-box">
                            <h5 class="fw-bold mb-3" style="color: var(--primary-deep);">
                                <i class="fa-solid fa-clipboard-check ms-1" style="color: var(--gold-dark);"></i>
                                شروط الانضمام
                            </h5>
                            <ul class="condition-list">
                                <li>إجازة معتمدة (للمسارات المتقدمة والإجازة)</li>
                                <li>إتقان أحكام التجويد نظرياً وعملياً</li>
                                <li>القدرة على التعامل مع التطبيقات الإلكترونية</li>
                                <li>اتصال إنترنت مستقر وبيئة هادئة للتدريس</li>
                            </ul>
                        </div>
                    </div>
                </div>

                {{-- Application Form Card --}}
                <div class="col-lg-8">
                    {{-- Server / AJAX Error Summary Banner --}}
                    <div id="formAlertBox"
                        class="alert alert-danger rounded-4 mb-4 {{ $errors->any() ? '' : 'd-none' }}" role="alert">
                        <div class="d-flex align-items-start gap-2">
                            <i class="fa-solid fa-triangle-exclamation mt-1"></i>
                            <div class="flex-grow-1">
                                <strong id="formAlertTitle">يرجى مراجعة وتصحيح الأخطاء التالية:</strong>
                                <ul id="formAlertList" class="mb-0 mt-2 ps-3 small">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>

                    <form id="teacherApplicationForm" class="reg-card" method="POST"
                        action="{{ route('teacher.apply') }}" enctype="multipart/form-data" novalidate>
                        @csrf
                        <input type="hidden" name="submission_token" id="submission_token"
                            value="{{ \Illuminate\Support\Str::uuid()->toString() }}">

                        {{-- =====================================================
                             SECTION 1: PERSONAL INFORMATION
                             ===================================================== --}}
                        <div class="form-section-block">
                            <div class="section-header-row">
                                <span class="section-step-badge">1</span>
                                <div>
                                    <h4 class="section-title-text">البيانات الشخصية</h4>
                                    <p class="section-desc-text">أدخل بياناتك الأساسية بدقة لسهولة التواصل معك</p>
                                </div>
                            </div>

                            {{-- Profile Photo Preview Uploader --}}
                            <div class="profile-photo-section {{ $errors->has('profile_photo') ? 'has-error' : '' }}"
                                id="profilePhotoBox">
                                <div class="profile-photo-wrapper">
                                    <div class="photo-preview-container" id="photoPreview">
                                        <i class="fa-solid fa-user" id="photoPlaceholderIcon"></i>
                                        <img src="" alt="معاينة الصورة الشخصية" id="profileImage">
                                    </div>
                                    <label for="profile_photo" class="upload-photo-btn"
                                        title="اختيار الصورة الشخصية" aria-label="رفع الصورة الشخصية">
                                        <i class="fa-solid fa-camera"></i>
                                    </label>
                                    <input type="file" name="profile_photo" id="profile_photo" hidden
                                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                </div>
                                <span class="fw-bold small" style="color: var(--primary-deep);">
                                    الصورة الشخصية <span class="req-star">*</span>
                                </span>
                                <span class="text-muted small" id="photoFileMeta">
                                    صورة واضحة بصيغة JPG أو PNG أو WEBP (بحد أقصى 5 ميجابايت)
                                </span>
                                <div class="field-error-text {{ $errors->has('profile_photo') ? 'show' : '' }}"
                                    id="error_profile_photo">
                                    @error('profile_photo')
                                        {{ $message }}
                                    @enderror
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="full_name" class="field-label">
                                        الاسم الكامل (الثلاثي على الأقل) <span class="req-star">*</span>
                                    </label>
                                    <input type="text" id="full_name" name="full_name"
                                        class="form-control @error('full_name') is-invalid @enderror"
                                        placeholder="مثال: أحمد محمد عبد الله" value="{{ old('full_name') }}"
                                        minlength="5" maxlength="150" required>
                                    <div class="field-error-text {{ $errors->has('full_name') ? 'show' : '' }}"
                                        id="error_full_name">
                                        @error('full_name')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="gender" class="field-label">
                                        الجنس <span class="req-star">*</span>
                                    </label>
                                    <select id="gender" name="gender"
                                        class="form-select @error('gender') is-invalid @enderror" required>
                                        <option value="" disabled {{ old('gender') ? '' : 'selected' }}>اختر الجنس</option>
                                        <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>ذكر</option>
                                        <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>أنثى</option>
                                    </select>
                                    <div class="field-error-text {{ $errors->has('gender') ? 'show' : '' }}"
                                        id="error_gender">
                                        @error('gender')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="email" class="field-label">
                                        البريد الإلكتروني <span class="req-star">*</span>
                                    </label>
                                    <input type="email" id="email" name="email"
                                        class="form-control @error('email') is-invalid @enderror"
                                        placeholder="name@example.com" value="{{ old('email') }}" maxlength="255"
                                        dir="ltr" style="text-align: right;" required>
                                    <div class="field-error-text {{ $errors->has('email') ? 'show' : '' }}"
                                        id="error_email">
                                        @error('email')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="phone" class="field-label">
                                        رقم الهاتف (واتساب مع رمز الدولة) <span class="req-star">*</span>
                                    </label>
                                    <input type="tel" id="phone" name="phone"
                                        class="form-control @error('phone') is-invalid @enderror"
                                        placeholder="+2010XXXXXXXX" value="{{ old('phone') }}" maxlength="20"
                                        dir="ltr" style="text-align: right;" required>
                                    <div class="field-error-text {{ $errors->has('phone') ? 'show' : '' }}"
                                        id="error_phone">
                                        @error('phone')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="originCountry" class="field-label">
                                        بلد الأصل (الجنسية) <span class="req-star">*</span>
                                    </label>
                                    <select name="origin_country" id="originCountry"
                                        class="form-select @error('origin_country') is-invalid @enderror" required>
                                        <option value="" disabled selected>اختر بلد الأصل</option>
                                    </select>
                                    <input type="hidden" id="old_origin_country" value="{{ old('origin_country') }}">
                                    <div class="field-error-text {{ $errors->has('origin_country') ? 'show' : '' }}"
                                        id="error_origin_country">
                                        @error('origin_country')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label for="residence_location" class="field-label">
                                        مكان الإقامة الحالي (الدولة - المدينة) <span class="req-star">*</span>
                                    </label>
                                    <input type="text" id="residence_location" name="residence_location"
                                        class="form-control @error('residence_location') is-invalid @enderror"
                                        placeholder="مثال: مصر - القاهرة" value="{{ old('residence_location') }}"
                                        minlength="2" maxlength="150" required>
                                    <div class="field-error-text {{ $errors->has('residence_location') ? 'show' : '' }}"
                                        id="error_residence_location">
                                        @error('residence_location')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- =====================================================
                             SECTION 2: ACADEMIC BACKGROUND, TRACKS & LANGUAGES
                             ===================================================== --}}
                        <div class="form-section-block">
                            <div class="section-header-row">
                                <span class="section-step-badge">2</span>
                                <div>
                                    <h4 class="section-title-text">الخلفية العلمية والمسارات</h4>
                                    <p class="section-desc-text">حدد مؤهلك العلمي والمسارات واللغات التي تجيد التدريس بها</p>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="qualification" class="field-label">
                                        المؤهل العلمي <span class="req-star">*</span>
                                    </label>
                                    <input type="text" id="qualification" name="qualification"
                                        class="form-control @error('qualification') is-invalid @enderror"
                                        placeholder="مثال: ليسانس أصول الدين / بكالوريوس الدراسات الإسلامية"
                                        value="{{ old('qualification') }}" minlength="2" maxlength="255" required>
                                    <div class="field-error-text {{ $errors->has('qualification') ? 'show' : '' }}"
                                        id="error_qualification">
                                        @error('qualification')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>

                                {{-- Tracks Selection Cards (Preserving old('tracks', [])) --}}
                                <div class="col-12">
                                    <label class="field-label">
                                        المسارات التي ترغب بتدريسها <span class="req-star">*</span>
                                    </label>
                                    @php
                                        $oldTracks = array_map('strval', (array) old('tracks', []));
                                    @endphp
                                    <div class="selection-group-box {{ $errors->has('tracks') || $errors->has('tracks.*') ? 'has-error' : '' }}"
                                        id="tracksGroupBox">
                                        <div class="row g-2">
                                            @forelse ($tracks as $track)
                                                <div class="col-sm-6 col-md-4">
                                                    <input type="checkbox" class="track-checkbox d-none" name="tracks[]"
                                                        id="track_{{ $track->id }}" value="{{ $track->id }}"
                                                        {{ in_array((string) $track->id, $oldTracks, true) ? 'checked' : '' }}>
                                                    <label class="track-card-label w-100 h-100"
                                                        for="track_{{ $track->id }}">
                                                        <div class="track-card-option">
                                                            <span class="fw-bold small">{{ $track->name }}</span>
                                                            <span class="track-check-indicator" aria-hidden="true">
                                                                <i class="fa-solid fa-check"></i>
                                                            </span>
                                                        </div>
                                                    </label>
                                                </div>
                                            @empty
                                                <div class="col-12 text-muted small text-center py-2">
                                                    لا توجد مسارات نشطة متاحة حالياً.
                                                </div>
                                            @endforelse
                                        </div>
                                    </div>
                                    <div class="field-error-text {{ $errors->has('tracks') || $errors->has('tracks.*') ? 'show' : '' }}"
                                        id="error_tracks">
                                        @error('tracks')
                                            {{ $message }}
                                        @enderror
                                        @error('tracks.*')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>

                                {{-- Languages Selection Pills --}}
                                <div class="col-12">
                                    <label class="field-label">
                                        اللغات التي تجيد التدريس بها <span class="req-star">*</span>
                                    </label>
                                    @php
                                        $languagesList = [
                                            'arabic' => 'العربية',
                                            'english' => 'الإنجليزية',
                                            'french' => 'الفرنسية',
                                            'urdu' => 'الأردية',
                                            'indonesian' => 'الإندونيسية',
                                            'turkish' => 'التركية',
                                            'spanish' => 'الإسبانية',
                                            'german' => 'الألمانية',
                                        ];
                                        $oldLanguages = (array) old('languages', []);
                                    @endphp
                                    <div class="selection-group-box {{ $errors->has('languages') || $errors->has('languages.*') ? 'has-error' : '' }}"
                                        id="languagesGroupBox">
                                        <div class="row g-2">
                                            @foreach ($languagesList as $key => $label)
                                                <div class="col-6 col-md-3">
                                                    <input class="lang-checkbox d-none" type="checkbox"
                                                        name="languages[]" value="{{ $key }}"
                                                        id="lang_{{ $key }}"
                                                        {{ in_array($key, $oldLanguages, true) ? 'checked' : '' }}>
                                                    <label class="lang-pill-label w-100" for="lang_{{ $key }}">
                                                        <div class="lang-pill-option">
                                                            <i class="fa-solid fa-language"></i>
                                                            <span>{{ $label }}</span>
                                                        </div>
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="field-error-text {{ $errors->has('languages') || $errors->has('languages.*') ? 'show' : '' }}"
                                        id="error_languages">
                                        @error('languages')
                                            {{ $message }}
                                        @enderror
                                        @error('languages.*')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- =====================================================
                             SECTION 3: EXPERIENCE & TECHNICAL SKILLS
                             ===================================================== --}}
                        <div class="form-section-block">
                            <div class="section-header-row">
                                <span class="section-step-badge">3</span>
                                <div>
                                    <h4 class="section-title-text">الخبرة والقدرات التقنية</h4>
                                    <p class="section-desc-text">تساعدنا هذه المعلومات في تقييم الجاهزية وتخصيص الساعات المناسبة</p>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="experience_years" class="field-label">
                                        عدد سنوات الخبرة التعليمية (0 - 60) <span class="req-star">*</span>
                                    </label>
                                    <input type="number" id="experience_years" name="experience_years"
                                        class="form-control @error('experience_years') is-invalid @enderror"
                                        min="0" max="60" placeholder="مثال: 5"
                                        value="{{ old('experience_years') }}" required>
                                    <div class="field-error-text {{ $errors->has('experience_years') ? 'show' : '' }}"
                                        id="error_experience_years">
                                        @error('experience_years')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="work_hours" class="field-label">
                                        ساعات العمل المتوقعة يومياً (1 - 16) <span class="req-star">*</span>
                                    </label>
                                    <input type="number" id="work_hours" name="work_hours"
                                        class="form-control @error('work_hours') is-invalid @enderror" min="1"
                                        max="16" placeholder="مثال: 4" value="{{ old('work_hours') }}" required>
                                    <div class="field-error-text {{ $errors->has('work_hours') ? 'show' : '' }}"
                                        id="error_work_hours">
                                        @error('work_hours')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="online_experience" class="field-label">
                                        الخبرة في التعليم عن بعد <span class="req-star">*</span>
                                    </label>
                                    <select id="online_experience" name="online_experience"
                                        class="form-select @error('online_experience') is-invalid @enderror" required>
                                        <option value="" disabled {{ old('online_experience') ? '' : 'selected' }}>اختر المستوى</option>
                                        <option value="beginner" {{ old('online_experience') === 'beginner' ? 'selected' : '' }}>
                                            مبتدئ (أول مرة)
                                        </option>
                                        <option value="intermediate" {{ old('online_experience') === 'intermediate' ? 'selected' : '' }}>
                                            متوسط (سنة إلى سنتين)
                                        </option>
                                        <option value="expert" {{ old('online_experience') === 'expert' ? 'selected' : '' }}>
                                            خبير (أكثر من سنتين)
                                        </option>
                                    </select>
                                    <div class="field-error-text {{ $errors->has('online_experience') ? 'show' : '' }}"
                                        id="error_online_experience">
                                        @error('online_experience')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="internet_quality" class="field-label">
                                        جودة اتصال الإنترنت <span class="req-star">*</span>
                                    </label>
                                    <select id="internet_quality" name="internet_quality"
                                        class="form-select @error('internet_quality') is-invalid @enderror" required>
                                        <option value="" disabled {{ old('internet_quality') ? '' : 'selected' }}>اختر الجودة</option>
                                        <option value="weak" {{ old('internet_quality') === 'weak' ? 'selected' : '' }}>ضعيف</option>
                                        <option value="acceptable" {{ old('internet_quality') === 'acceptable' ? 'selected' : '' }}>
                                            مقبول (تقطيع نادر)
                                        </option>
                                        <option value="good" {{ old('internet_quality') === 'good' ? 'selected' : '' }}>
                                            جيد (مستقر غالباً)
                                        </option>
                                        <option value="excellent" {{ old('internet_quality') === 'excellent' ? 'selected' : '' }}>
                                            ممتاز (سرعة عالية وثبات)
                                        </option>
                                    </select>
                                    <div class="field-error-text {{ $errors->has('internet_quality') ? 'show' : '' }}"
                                        id="error_internet_quality">
                                        @error('internet_quality')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label for="tech_skills" class="field-label">
                                        المهارات التقنية واستخدام التطبيقات <span class="req-star">*</span>
                                    </label>
                                    <select id="tech_skills" name="tech_skills"
                                        class="form-select @error('tech_skills') is-invalid @enderror" required>
                                        <option value="" disabled {{ old('tech_skills') ? '' : 'selected' }}>اختر المستوى</option>
                                        <option value="beginner" {{ old('tech_skills') === 'beginner' ? 'selected' : '' }}>
                                            مبتدئ (أحتاج بعض المساعدة)
                                        </option>
                                        <option value="intermediate" {{ old('tech_skills') === 'intermediate' ? 'selected' : '' }}>
                                            متوسط (أتعامل مع التطبيقات بسهولة)
                                        </option>
                                        <option value="advanced" {{ old('tech_skills') === 'advanced' ? 'selected' : '' }}>
                                            متقدم (أجيد التقنيات باحتراف)
                                        </option>
                                    </select>
                                    <div class="field-error-text {{ $errors->has('tech_skills') ? 'show' : '' }}"
                                        id="error_tech_skills">
                                        @error('tech_skills')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- =====================================================
                             SECTION 4: ATTACHMENTS & CERTIFICATES
                             ===================================================== --}}
                        <div class="form-section-block">
                            <div class="section-header-row">
                                <span class="section-step-badge">4</span>
                                <div>
                                    <h4 class="section-title-text">المرفقات والشهادات</h4>
                                    <p class="section-desc-text">اذكر إجازاتك القرآنية وارفق سيرتك الذاتية بصيغة PDF</p>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label for="ijazas_text" class="field-label mb-0">
                                            الإجازات الحاصل عليها <span class="text-muted fw-normal">(اختياري)</span>
                                        </label>
                                        <small class="text-muted" id="ijazasCounter">0 / 2000</small>
                                    </div>
                                    <textarea id="ijazas_text" name="ijazas_text"
                                        class="form-control @error('ijazas_text') is-invalid @enderror" rows="3"
                                        maxlength="2000"
                                        placeholder="اذكر الروايات أو القراءات المجاز بها والشيخ المجيز إن وجدت...">{{ old('ijazas_text') }}</textarea>
                                    <div class="field-error-text {{ $errors->has('ijazas_text') ? 'show' : '' }}"
                                        id="error_ijazas_text">
                                        @error('ijazas_text')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="field-label">
                                        السيرة الذاتية وشهادات الإجازة (PDF) <span class="req-star">*</span>
                                    </label>
                                    <label class="file-upload-box {{ $errors->has('cv_pdf') ? 'has-error' : '' }}"
                                        id="pdfDropZone" for="pdfUpload">
                                        <input type="file" id="pdfUpload" name="cv_pdf" hidden
                                            accept=".pdf,application/pdf">
                                        <div class="file-icon-circle" id="pdfIconCircle">
                                            <i class="fa-solid fa-cloud-arrow-up" id="pdfIcon"></i>
                                        </div>
                                        <span class="file-text" id="pdfFileText">اسحب ملف PDF هنا أو اضغط للاختيار</span>
                                        <span class="file-sub" id="pdfFileSub">ملف PDF واحد يتضمن السيرة الذاتية والشهادات (حد أقصى 10 ميجابايت)</span>
                                    </label>
                                    <div class="field-error-text text-center {{ $errors->has('cv_pdf') ? 'show' : '' }}"
                                        id="error_cv_pdf">
                                        @error('cv_pdf')
                                            {{ $message }}
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Submit Footer --}}
                        <div class="text-center pt-2">
                            <button type="submit" class="btn-submit" id="submitApplicationBtn">
                                <span id="submitBtnIcon"><i class="fa-solid fa-paper-plane"></i></span>
                                <span id="submitBtnText">إرسال طلب الانضمام</span>
                                <span id="submitBtnSpinner" class="spinner-border spinner-border-sm d-none"
                                    role="status" aria-hidden="true"></span>
                            </button>
                            <p class="text-muted small mt-3 mb-0">
                                <i class="fa-solid fa-shield-halved ms-1" style="color: var(--primary-dark);"></i>
                                جميع بياناتك ومرفقاتك تُعامل بسرية تامة وفق
                                <a href="{{ route('policies') }}" class="fw-bold text-decoration-none"
                                    style="color: var(--primary-dark);">سياسة الخصوصية</a>
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    {{-- =========================================
         CELEBRATORY NON-DISMISSIBLE SUCCESS MODAL
         ========================================= --}}
    <div class="modal fade" id="applicationSuccessModal" tabindex="-1"
        aria-labelledby="applicationSuccessModalLabel" aria-hidden="true" data-bs-backdrop="static"
        data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content success-modal-content">
                <div class="success-modal-banner"></div>
                <div class="modal-body text-center p-4 p-md-5">
                    <div class="success-checkmark-circle" aria-hidden="true">
                        <i class="fa-solid fa-check"></i>
                    </div>

                    <h3 class="fw-black mb-2" id="applicationSuccessModalLabel"
                        style="color: var(--primary-deep); font-weight: 900;">
                        تم إرسال طلبك بنجاح!
                    </h3>

                    <div class="ref-badge" id="successRefBadge">
                        <i class="fa-solid fa-hashtag"></i>
                        <span id="successApplicationId">رقم الطلب: #—</span>
                    </div>

                    <p class="text-muted mb-4" id="successModalMessage" style="line-height: 1.85;">
                        سيقوم فريق الإدارة بمراجعة بياناتك وسيرتك الذاتية والتواصل معك عبر الواتساب أو البريد الإلكتروني
                        قريباً.
                    </p>

                    <a href="{{ route('welcome') }}" class="btn-modal-home" id="successHomeLink">
                        <i class="fa-solid fa-house"></i>
                        <span>الذهاب للصفحة الرئيسية</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- =========================================
         MEGA FOOTER
         ========================================= --}}
    <footer>
        <div class="container">
            <div class="row gy-5">
                <div class="col-lg-4 col-md-6">
                    <img src="{{ asset('images/mainlogo.png') }}" alt="شعار ورتل" class="footer-logo">
                    <p class="footer-desc">
                        ورتل.. رفيقك في رحلة تعلم القرآن الكريم. نسعى لربط المسلمين بكتاب الله عبر تقنيات حديثة وكوادر
                        تعليمية مجازة بالسند المتصل.
                    </p>
                    <div class="social-icons">
                        <a href="https://www.facebook.com/share/1HZASt1L9h/?mibextid=wwXIfr" target="_blank"
                            rel="noopener noreferrer" aria-label="فيسبوك ورتل">
                            <i class="fa-brands fa-facebook-f"></i>
                        </a>
                        <a href="https://www.instagram.com/wartil20?igsh=MWxidnk0cjl4YXpwNw==" target="_blank"
                            rel="noopener noreferrer" aria-label="إنستغرام ورتل">
                            <i class="fa-brands fa-instagram"></i>
                        </a>
                    </div>
                </div>

                <div class="col-lg-2 col-md-6">
                    <h5 class="footer-title">خريطة الموقع</h5>
                    <ul class="footer-links">
                        <li><a href="{{ route('welcome') }}"><i class="fa-solid fa-chevron-left"></i> الرئيسية</a></li>
                        <li><a href="{{ route('welcome') }}#about"><i class="fa-solid fa-chevron-left"></i> من نحن</a></li>
                        <li><a href="{{ route('welcome') }}#packages"><i class="fa-solid fa-chevron-left"></i> الباقات</a></li>
                        <li><a href="{{ route('teacher.index') }}"><i class="fa-solid fa-chevron-left"></i> انضم كمعلم</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h5 class="footer-title">المساعدة</h5>
                    <ul class="footer-links">
                        <li><a href="{{ route('policies') }}"><i class="fa-solid fa-chevron-left"></i> سياسة الخصوصية</a></li>
                        <li><a href="{{ route('welcome') }}#contact"><i class="fa-solid fa-chevron-left"></i> تواصل معنا</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h5 class="footer-title">اشترك في النشرة</h5>
                    <p class="small mb-3" style="color: #c4d6d1;">احصل على أحدث المقالات والنصائح القرآنية.</p>
                    <form id="footerNewsletterForm" class="newsletter-form" novalidate>
                        <input type="email" id="footerNewsletterEmail" placeholder="البريد الإلكتروني"
                            aria-label="البريد الإلكتروني للنشرة" required>
                        <button type="submit" aria-label="اشتراك في النشرة">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </form>
                    <div id="footerNewsletterFeedback" class="small fw-bold mt-2" aria-live="polite"></div>
                </div>
            </div>

            <div class="footer-bottom">
                <div class="row align-items-center">
                    <div class="col-md-6 text-center text-md-end">
                        &copy; {{ date('Y') }} جميع الحقوق محفوظة لمنصة <strong>ورتل</strong>.
                    </div>
                    <div class="col-md-6 text-center text-md-start mt-2 mt-md-0">
                        صُمم بعناية لخدمة كتاب الله الكريم
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('teacherApplicationForm');
            const submitBtn = document.getElementById('submitApplicationBtn');
            const submitBtnText = document.getElementById('submitBtnText');
            const submitBtnIcon = document.getElementById('submitBtnIcon');
            const submitBtnSpinner = document.getElementById('submitBtnSpinner');
            const formAlertBox = document.getElementById('formAlertBox');
            const formAlertList = document.getElementById('formAlertList');

            const MAX_PHOTO_BYTES = 5 * 1024 * 1024; // 5MB
            const MAX_CV_BYTES = 10 * 1024 * 1024; // 10MB
            const ALLOWED_PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
            const ALLOWED_PHOTO_EXT = ['jpg', 'jpeg', 'png', 'webp'];

            let isSubmitting = false;
            let hasSubmitted = false;

            // Ensure submission_token always has a unique value
            const tokenInput = document.getElementById('submission_token');
            if (tokenInput && !tokenInput.value.trim()) {
                tokenInput.value = (window.crypto && crypto.randomUUID)
                    ? crypto.randomUUID()
                    : 'tok-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12);
            }

            // 1. Populate Country Select
            const countryList = [
                { name: 'مصر', code: 'EG' },
                { name: 'السعودية', code: 'SA' },
                { name: 'الإمارات', code: 'AE' },
                { name: 'الكويت', code: 'KW' },
                { name: 'قطر', code: 'QA' },
                { name: 'البحرين', code: 'BH' },
                { name: 'عمان', code: 'OM' },
                { name: 'الأردن', code: 'JO' },
                { name: 'المغرب', code: 'MA' },
                { name: 'الجزائر', code: 'DZ' },
                { name: 'تونس', code: 'TN' },
                { name: 'فلسطين', code: 'PS' },
                { name: 'العراق', code: 'IQ' },
                { name: 'لبنان', code: 'LB' },
                { name: 'ليبيا', code: 'LY' },
                { name: 'السودان', code: 'SD' },
                { name: 'اليمن', code: 'YE' },
                { name: 'سوريا', code: 'SY' },
                { name: 'تركيا', code: 'TR' },
                { name: 'ماليزيا', code: 'MY' },
                { name: 'إندونيسيا', code: 'ID' },
                { name: 'باكستان', code: 'PK' },
                { name: 'الولايات المتحدة', code: 'US' },
                { name: 'المملكة المتحدة', code: 'GB' },
                { name: 'كندا', code: 'CA' },
                { name: 'ألمانيا', code: 'DE' },
                { name: 'فرنسا', code: 'FR' },
                { name: 'أستراليا', code: 'AU' },
                { name: 'دولة أخرى', code: 'OTHER' }
            ];

            const originSelect = document.getElementById('originCountry');
            const oldCountry = (document.getElementById('old_origin_country')?.value || '').trim();
            if (originSelect) {
                originSelect.innerHTML = '<option value="" disabled ' + (oldCountry ? '' : 'selected') + '>اختر بلد الأصل</option>';
                countryList.forEach(country => {
                    const option = document.createElement('option');
                    option.value = country.code;
                    option.textContent = country.name;
                    if (country.code === oldCountry) {
                        option.selected = true;
                    }
                    originSelect.appendChild(option);
                });
            }

            // 2. Ijazas character counter
            const ijazasInput = document.getElementById('ijazas_text');
            const ijazasCounter = document.getElementById('ijazasCounter');
            function updateIjazasCounter() {
                if (ijazasInput && ijazasCounter) {
                    ijazasCounter.textContent = ijazasInput.value.length + ' / 2000';
                }
            }
            if (ijazasInput) {
                ijazasInput.addEventListener('input', updateIjazasCounter);
                updateIjazasCounter();
            }

            // 3. Error Helpers
            function setFieldError(fieldName, message) {
                const errEl = document.getElementById('error_' + fieldName);
                if (errEl) {
                    errEl.textContent = message || '';
                    errEl.classList.toggle('show', Boolean(message));
                }

                if (fieldName === 'profile_photo') {
                    document.getElementById('profilePhotoBox')?.classList.toggle('has-error', Boolean(message));
                    return;
                }
                if (fieldName === 'tracks') {
                    document.getElementById('tracksGroupBox')?.classList.toggle('has-error', Boolean(message));
                    return;
                }
                if (fieldName === 'languages') {
                    document.getElementById('languagesGroupBox')?.classList.toggle('has-error', Boolean(message));
                    return;
                }
                if (fieldName === 'cv_pdf') {
                    document.getElementById('pdfDropZone')?.classList.toggle('has-error', Boolean(message));
                    return;
                }

                const inputEl = form?.querySelector('[name="' + fieldName + '"]');
                if (inputEl) {
                    inputEl.classList.toggle('is-invalid', Boolean(message));
                }
            }

            function clearAllErrors() {
                const fieldNames = [
                    'profile_photo', 'full_name', 'gender', 'email', 'phone',
                    'origin_country', 'residence_location', 'qualification',
                    'tracks', 'languages', 'experience_years', 'work_hours',
                    'online_experience', 'internet_quality', 'tech_skills',
                    'ijazas_text', 'cv_pdf'
                ];
                fieldNames.forEach(name => setFieldError(name, ''));
                if (formAlertBox) {
                    formAlertBox.classList.add('d-none');
                }
                if (formAlertList) {
                    formAlertList.innerHTML = '';
                }
            }

            function showAlertSummary(messages) {
                if (!formAlertBox || !formAlertList) return;
                formAlertList.innerHTML = '';
                messages.forEach(msg => {
                    const li = document.createElement('li');
                    li.textContent = msg;
                    formAlertList.appendChild(li);
                });
                formAlertBox.classList.remove('d-none');
            }

            function getFileExtension(fileName) {
                const parts = (fileName || '').split('.');
                return parts.length > 1 ? parts.pop().toLowerCase() : '';
            }

            function formatFileSizeMb(bytes) {
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            }

            // 4. Profile Photo Preview & Instant Validation
            const photoInput = document.getElementById('profile_photo');
            const profileImage = document.getElementById('profileImage');
            const photoIcon = document.getElementById('photoPlaceholderIcon');
            const photoFileMeta = document.getElementById('photoFileMeta');

            function validateProfilePhoto() {
                const file = photoInput?.files?.[0];
                if (!file) {
                    setFieldError('profile_photo', 'يرجى اختيار الصورة الشخصية.');
                    return false;
                }
                const ext = getFileExtension(file.name);
                if (!ALLOWED_PHOTO_TYPES.includes(file.type) && !ALLOWED_PHOTO_EXT.includes(ext)) {
                    setFieldError('profile_photo', 'صيغة الصورة غير مدعومة. المسموح: JPG، JPEG، PNG، WEBP.');
                    return false;
                }
                if (file.size > MAX_PHOTO_BYTES) {
                    setFieldError('profile_photo', 'حجم الصورة يتجاوز الحد الأقصى المسموح (5 ميجابايت).');
                    return false;
                }
                setFieldError('profile_photo', '');
                return true;
            }

            if (photoInput) {
                photoInput.addEventListener('change', function() {
                    const file = this.files?.[0];
                    if (!file) {
                        profileImage.style.display = 'none';
                        photoIcon.style.display = 'block';
                        photoFileMeta.textContent = 'صورة واضحة بصيغة JPG أو PNG أو WEBP (بحد أقصى 5 ميجابايت)';
                        validateProfilePhoto();
                        return;
                    }

                    if (!validateProfilePhoto()) {
                        profileImage.style.display = 'none';
                        photoIcon.style.display = 'block';
                        return;
                    }

                    photoFileMeta.textContent = file.name + ' (' + formatFileSizeMb(file.size) + ')';
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        profileImage.src = e.target.result;
                        profileImage.style.display = 'block';
                        photoIcon.style.display = 'none';
                    };
                    reader.readAsDataURL(file);
                });
            }

            // 5. Drag & Drop PDF Upload + Instant Validation
            const pdfInput = document.getElementById('pdfUpload');
            const pdfDropZone = document.getElementById('pdfDropZone');
            const pdfFileText = document.getElementById('pdfFileText');
            const pdfFileSub = document.getElementById('pdfFileSub');
            const pdfIcon = document.getElementById('pdfIcon');

            function updatePdfPreview(file) {
                if (!file) {
                    pdfDropZone.classList.remove('active');
                    pdfFileText.textContent = 'اسحب ملف PDF هنا أو اضغط للاختيار';
                    pdfFileSub.textContent = 'ملف PDF واحد يتضمن السيرة الذاتية والشهادات (حد أقصى 10 ميجابايت)';
                    pdfIcon.className = 'fa-solid fa-cloud-arrow-up';
                    return;
                }
                pdfDropZone.classList.add('active');
                pdfFileText.textContent = file.name;
                pdfFileSub.textContent = 'تم إرفاق الملف بنجاح • الحجم: ' + formatFileSizeMb(file.size);
                pdfIcon.className = 'fa-solid fa-file-pdf';
            }

            function validateCvPdf() {
                const file = pdfInput?.files?.[0];
                if (!file) {
                    setFieldError('cv_pdf', 'يرجى رفع ملف السيرة الذاتية بصيغة PDF.');
                    return false;
                }
                const ext = getFileExtension(file.name);
                if (file.type !== 'application/pdf' && ext !== 'pdf') {
                    setFieldError('cv_pdf', 'يجب أن يكون ملف السيرة الذاتية بصيغة PDF فقط.');
                    return false;
                }
                if (file.size > MAX_CV_BYTES) {
                    setFieldError('cv_pdf', 'حجم ملف السيرة الذاتية يتجاوز 10 ميجابايت.');
                    return false;
                }
                setFieldError('cv_pdf', '');
                return true;
            }

            if (pdfInput && pdfDropZone) {
                pdfInput.addEventListener('change', function() {
                    const file = this.files?.[0];
                    if (file && validateCvPdf()) {
                        updatePdfPreview(file);
                    } else {
                        updatePdfPreview(null);
                    }
                });

                ['dragenter', 'dragover'].forEach(evtName => {
                    pdfDropZone.addEventListener(evtName, function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        pdfDropZone.classList.add('drag-over');
                    });
                });

                ['dragleave', 'drop'].forEach(evtName => {
                    pdfDropZone.addEventListener(evtName, function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        pdfDropZone.classList.remove('drag-over');
                    });
                });

                pdfDropZone.addEventListener('drop', function(e) {
                    const droppedFiles = e.dataTransfer?.files;
                    if (droppedFiles && droppedFiles.length > 0) {
                        const dt = new DataTransfer();
                        dt.items.add(droppedFiles[0]);
                        pdfInput.files = dt.files;
                        pdfInput.dispatchEvent(new Event('change'));
                    }
                });
            }

            // 6. Complete Field Validators
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            const phoneRegex = /^[+]?[0-9\s\-()]{8,20}$/;

            function validateField(name) {
                switch (name) {
                    case 'profile_photo':
                        return validateProfilePhoto();
                    case 'cv_pdf':
                        return validateCvPdf();
                    case 'full_name': {
                        const val = (document.getElementById('full_name')?.value || '').trim();
                        if (!val) { setFieldError(name, 'الاسم الكامل مطلوب.'); return false; }
                        if (val.length < 5) { setFieldError(name, 'الاسم الكامل يجب ألا يقل عن 5 أحرف.'); return false; }
                        if (val.length > 150) { setFieldError(name, 'الاسم الكامل يجب ألا يتجاوز 150 حرفاً.'); return false; }
                        setFieldError(name, '');
                        return true;
                    }
                    case 'gender': {
                        const val = document.getElementById('gender')?.value || '';
                        if (!['male', 'female'].includes(val)) { setFieldError(name, 'يرجى اختيار الجنس.'); return false; }
                        setFieldError(name, '');
                        return true;
                    }
                    case 'email': {
                        const val = (document.getElementById('email')?.value || '').trim();
                        if (!val) { setFieldError(name, 'البريد الإلكتروني مطلوب.'); return false; }
                        if (!emailRegex.test(val)) { setFieldError(name, 'صيغة البريد الإلكتروني غير صحيحة.'); return false; }
                        setFieldError(name, '');
                        return true;
                    }
                    case 'phone': {
                        const val = (document.getElementById('phone')?.value || '').trim();
                        const digitsCount = val.replace(/[^0-9]/g, '').length;
                        if (!val) { setFieldError(name, 'رقم الهاتف مطلوب.'); return false; }
                        if (!phoneRegex.test(val) || digitsCount < 8) {
                            setFieldError(name, 'يرجى إدخال رقم هاتف صحيح (8 إلى 20 خانة).');
                            return false;
                        }
                        setFieldError(name, '');
                        return true;
                    }
                    case 'origin_country': {
                        const val = (document.getElementById('originCountry')?.value || '').trim();
                        if (!val) { setFieldError(name, 'يرجى اختيار بلد الأصل.'); return false; }
                        setFieldError(name, '');
                        return true;
                    }
                    case 'residence_location': {
                        const val = (document.getElementById('residence_location')?.value || '').trim();
                        if (val.length < 2) { setFieldError(name, 'يرجى إدخال مكان الإقامة الحالي.'); return false; }
                        setFieldError(name, '');
                        return true;
                    }
                    case 'qualification': {
                        const val = (document.getElementById('qualification')?.value || '').trim();
                        if (val.length < 2) { setFieldError(name, 'يرجى إدخال المؤهل العلمي.'); return false; }
                        setFieldError(name, '');
                        return true;
                    }
                    case 'tracks': {
                        const checked = form.querySelectorAll('input[name="tracks[]"]:checked').length;
                        if (checked < 1) { setFieldError('tracks', 'يجب اختيار مسار تعليمي واحد على الأقل.'); return false; }
                        setFieldError('tracks', '');
                        return true;
                    }
                    case 'languages': {
                        const checked = form.querySelectorAll('input[name="languages[]"]:checked').length;
                        if (checked < 1) { setFieldError('languages', 'يجب اختيار لغة واحدة على الأقل.'); return false; }
                        setFieldError('languages', '');
                        return true;
                    }
                    case 'experience_years': {
                        const raw = (document.getElementById('experience_years')?.value || '').trim();
                        const num = Number(raw);
                        if (raw === '' || !Number.isInteger(num) || num < 0 || num > 60) {
                            setFieldError(name, 'أدخل عدد سنوات خبرة صحيح بين 0 و 60.');
                            return false;
                        }
                        setFieldError(name, '');
                        return true;
                    }
                    case 'work_hours': {
                        const raw = (document.getElementById('work_hours')?.value || '').trim();
                        const num = Number(raw);
                        if (raw === '' || !Number.isInteger(num) || num < 1 || num > 16) {
                            setFieldError(name, 'أدخل عدد ساعات عمل يومية بين 1 و 16 ساعة.');
                            return false;
                        }
                        setFieldError(name, '');
                        return true;
                    }
                    case 'online_experience': {
                        const val = document.getElementById('online_experience')?.value || '';
                        if (!['beginner', 'intermediate', 'expert'].includes(val)) {
                            setFieldError(name, 'يرجى تحديد مستوى الخبرة في التعليم عن بعد.');
                            return false;
                        }
                        setFieldError(name, '');
                        return true;
                    }
                    case 'internet_quality': {
                        const val = document.getElementById('internet_quality')?.value || '';
                        if (!['weak', 'acceptable', 'good', 'excellent'].includes(val)) {
                            setFieldError(name, 'يرجى تحديد جودة اتصال الإنترنت.');
                            return false;
                        }
                        setFieldError(name, '');
                        return true;
                    }
                    case 'tech_skills': {
                        const val = document.getElementById('tech_skills')?.value || '';
                        if (!['beginner', 'intermediate', 'advanced'].includes(val)) {
                            setFieldError(name, 'يرجى تحديد مستوى المهارات التقنية.');
                            return false;
                        }
                        setFieldError(name, '');
                        return true;
                    }
                    case 'ijazas_text': {
                        const val = document.getElementById('ijazas_text')?.value || '';
                        if (val.length > 2000) {
                            setFieldError(name, 'نص الإجازات يجب ألا يتجاوز 2000 حرف.');
                            return false;
                        }
                        setFieldError(name, '');
                        return true;
                    }
                    default:
                        return true;
                }
            }

            // Real-time validation hooks
            ['full_name', 'gender', 'email', 'phone', 'origin_country', 'residence_location',
                'qualification', 'experience_years', 'work_hours', 'online_experience',
                'internet_quality', 'tech_skills', 'ijazas_text'
            ].forEach(name => {
                const el = form?.querySelector('[name="' + name + '"]');
                if (!el) return;
                el.addEventListener('blur', () => validateField(name));
                el.addEventListener('input', () => {
                    if (el.classList.contains('is-invalid')) {
                        validateField(name);
                    }
                });
                el.addEventListener('change', () => validateField(name));
            });

            form?.querySelectorAll('input[name="tracks[]"]').forEach(cb => {
                cb.addEventListener('change', () => validateField('tracks'));
            });

            form?.querySelectorAll('input[name="languages[]"]').forEach(cb => {
                cb.addEventListener('change', () => validateField('languages'));
            });

            function scrollToFirstError() {
                const firstErr = document.querySelector('.field-error-text.show, .is-invalid, .has-error');
                if (firstErr) {
                    const target = firstErr.closest('.col-12, .col-md-6, .profile-photo-section, .form-section-block') || firstErr;
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                } else if (formAlertBox && !formAlertBox.classList.contains('d-none')) {
                    formAlertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }

            // 7. Success Modal Helper
            function openSuccessModal(applicationId, message, redirectUrl) {
                const idEl = document.getElementById('successApplicationId');
                const msgEl = document.getElementById('successModalMessage');
                const homeLink = document.getElementById('successHomeLink');
                const refBadge = document.getElementById('successRefBadge');

                if (idEl && applicationId) {
                    idEl.textContent = 'رقم الطلب: #' + applicationId;
                    if (refBadge) refBadge.style.display = 'inline-flex';
                } else if (refBadge) {
                    refBadge.style.display = 'none';
                }

                if (msgEl && message) {
                    msgEl.textContent = message;
                }

                if (homeLink && redirectUrl) {
                    homeLink.href = redirectUrl;
                }

                const modalEl = document.getElementById('applicationSuccessModal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    const modal = bootstrap.Modal.getOrCreateInstance(modalEl, {
                        backdrop: 'static',
                        keyboard: false
                    });
                    modal.show();
                }
            }

            // Auto-open modal on PRG session fallback
            @if (session('application_submitted'))
                hasSubmitted = true;
                if (submitBtn) submitBtn.disabled = true;
                openSuccessModal(
                    @json(session('application_submitted.id')),
                    @json(session('application_submitted.message')),
                    @json(route('welcome'))
                );
            @endif

            // 8. Lock Helpers & Anti-Double-Submit AJAX Flow
            function setSubmittingState(active) {
                isSubmitting = active;
                if (!submitBtn) return;
                submitBtn.disabled = active || hasSubmitted;
                if (submitBtnSpinner) submitBtnSpinner.classList.toggle('d-none', !active);
                if (submitBtnIcon) submitBtnIcon.classList.toggle('d-none', active);
                if (submitBtnText) {
                    submitBtnText.textContent = active
                        ? 'جاري إرسال الطلب ورفع المرفقات...'
                        : (hasSubmitted ? 'تم إرسال الطلب بنجاح' : 'إرسال طلب الانضمام');
                }
            }

            // Prevent Enter key re-submission while submitting or after success
            if (form) {
                form.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' && (isSubmitting || hasSubmitted)) {
                        e.preventDefault();
                    }
                });

                form.addEventListener('submit', async function(e) {
                    e.preventDefault();

                    if (isSubmitting || hasSubmitted) {
                        return;
                    }

                    clearAllErrors();

                    const fieldsToValidate = [
                        'profile_photo', 'full_name', 'gender', 'email', 'phone',
                        'origin_country', 'residence_location', 'qualification',
                        'tracks', 'languages', 'experience_years', 'work_hours',
                        'online_experience', 'internet_quality', 'tech_skills',
                        'ijazas_text', 'cv_pdf'
                    ];

                    let isValid = true;
                    const summaryMessages = [];

                    fieldsToValidate.forEach(fieldName => {
                        if (!validateField(fieldName)) {
                            isValid = false;
                            const errMsg = document.getElementById('error_' + fieldName)?.textContent?.trim();
                            if (errMsg && !summaryMessages.includes(errMsg)) {
                                summaryMessages.push(errMsg);
                            }
                        }
                    });

                    if (!isValid) {
                        showAlertSummary(summaryMessages.length ? summaryMessages : ['يرجى استكمال جميع الحقول المطلوبة بشكل صحيح.']);
                        scrollToFirstError();
                        return;
                    }

                    setSubmittingState(true);

                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: new FormData(form)
                        });

                        let data = {};
                        try {
                            data = await response.json();
                        } catch (_) {
                            data = {};
                        }

                        if ((response.status === 200 || response.status === 201) && data.status === 'success') {
                            hasSubmitted = true;
                            setSubmittingState(false);
                            form.reset();
                            updatePdfPreview(null);
                            if (profileImage) profileImage.style.display = 'none';
                            if (photoIcon) photoIcon.style.display = 'block';
                            updateIjazasCounter();

                            openSuccessModal(
                                data.application_id,
                                data.message || 'سيقوم فريق الإدارة بمراجعة بياناتك وسيرتك الذاتية والتواصل معك عبر الواتساب أو البريد الإلكتروني قريباً.',
                                data.redirect_url || @json(route('welcome'))
                            );
                            return;
                        }

                        if (response.status === 422 && data.errors) {
                            const serverMessages = [];
                            Object.entries(data.errors).forEach(([rawKey, messages]) => {
                                const normalizedKey = rawKey.split('.')[0];
                                const firstMessage = Array.isArray(messages) ? messages[0] : String(messages);
                                if (firstMessage) {
                                    setFieldError(normalizedKey, firstMessage);
                                    if (!serverMessages.includes(firstMessage)) {
                                        serverMessages.push(firstMessage);
                                    }
                                }
                            });
                            showAlertSummary(serverMessages.length ? serverMessages : [data.message || 'يرجى تصحيح البيانات المدخلة.']);
                            setSubmittingState(false);
                            scrollToFirstError();
                            return;
                        }

                        showAlertSummary([data.message || 'تعذر إرسال الطلب حالياً، يرجى المحاولة مرة أخرى.']);
                        setSubmittingState(false);
                        scrollToFirstError();
                    } catch (_) {
                        showAlertSummary(['تعذر الاتصال بالخادم، يرجى التأكد من اتصال الإنترنت والمحاولة مرة أخرى.']);
                        setSubmittingState(false);
                        scrollToFirstError();
                    }
                });
            }

            // 9. Footer Newsletter Handler (No Broken Reload)
            const newsletterForm = document.getElementById('footerNewsletterForm');
            if (newsletterForm) {
                newsletterForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const emailEl = document.getElementById('footerNewsletterEmail');
                    const feedbackEl = document.getElementById('footerNewsletterFeedback');
                    const val = (emailEl?.value || '').trim();

                    if (!emailRegex.test(val)) {
                        feedbackEl.style.color = '#fca5a5';
                        feedbackEl.textContent = 'يرجى إدخال بريد إلكتروني صحيح.';
                        emailEl?.focus();
                        return;
                    }

                    feedbackEl.style.color = '#86efac';
                    feedbackEl.textContent = 'شكراً لاشتراكك في نشرة ورتل!';
                    newsletterForm.reset();
                });
            }
        });
    </script>
</body>

</html>
