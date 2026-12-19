<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description"
        content="تطبيق ورتل - منصة تعليم القرآن الكريم التفاعلية بالصوت والصورة مع نخبة من المعلمين والمعلمات المجازين بالسند المتصل على مدار الساعة.">
    <title>تطبيق ورتل - منصة تعليم القرآن الكريم</title>
    <link rel="icon" href="{{ asset('images/mainlogo.png') }}" type="image/png">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css">
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.theme.default.min.css">

    <style>
        :root {
            /* Brand Identity (Preserved) */
            --primary-dark: #2d8a74;
            --primary-main: var(--primary-dark);
            --primary-deep: #1e4d42;
            --primary-medium: #4fb299;
            --primary-light: #f0f9f7;
            --gold-main: #d4a753;
            --gold-dark: #b3893f;
            --gold-light: #fdf5e6;

            /* UI Colors */
            --bg-body: #ffffff;
            --bg-soft: #f8fbfa;
            --text-main: #1e4d42;
            --text-muted: #5c7d75;
            --border-soft: rgba(45, 138, 116, 0.12);
            --shadow-soft: 0 12px 32px rgba(30, 77, 66, 0.06);
            --shadow-hover: 0 22px 48px rgba(30, 77, 66, 0.12);
        }

        /* =========================================
           1. GLOBAL BASE & RESPONSIVE SAFETY
           ========================================= */
        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            overflow-x: hidden;
            width: 100%;
        }

        body {
            font-family: 'Cairo', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            overflow-x: hidden;
            width: 100%;
            -webkit-font-smoothing: antialiased;
            line-height: 1.7;
        }

        body.nav-locked {
            overflow: hidden !important;
        }

        img {
            max-width: 100%;
        }

        section[id],
        div[id="download-app"] {
            scroll-margin-top: 90px;
        }

        #download-app {
            scroll-margin-top: 110px;
        }

        /* Shared Section Typography */
        .section-header {
            text-align: center;
            max-width: 720px;
            margin: 0 auto 3rem;
        }

        .section-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 18px;
            border-radius: 50px;
            background: var(--gold-light);
            color: var(--gold-dark);
            border: 1px solid rgba(212, 167, 83, 0.35);
            font-weight: 800;
            font-size: 0.85rem;
            margin-bottom: 14px;
            letter-spacing: 0.2px;
        }

        .section-title {
            font-size: clamp(1.75rem, 3.2vw, 2.55rem);
            font-weight: 900;
            color: var(--text-main);
            line-height: 1.3;
            margin-bottom: 12px;
        }

        .section-subtitle {
            color: var(--text-muted);
            font-size: clamp(0.95rem, 1.4vw, 1.08rem);
            margin-bottom: 0;
            line-height: 1.8;
        }

        /* =========================================
           2. NAVBAR
           ========================================= */
        .navbar {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 12px 0;
            border-bottom: 1px solid rgba(30, 77, 66, 0.06);
            transition: box-shadow 0.3s ease, padding 0.3s ease;
            z-index: 1030;
        }

        .navbar.scrolled {
            padding: 9px 0;
            box-shadow: 0 10px 30px rgba(30, 77, 66, 0.08);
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
            font-size: 1.35rem;
            color: var(--primary-deep);
            letter-spacing: -0.5px;
        }

        .navbar-toggler {
            border: 1px solid var(--border-soft);
            border-radius: 12px;
            min-width: 44px;
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-dark);
            background: var(--primary-light);
            transition: 0.25s ease;
        }

        .navbar-toggler:focus {
            box-shadow: 0 0 0 4px rgba(45, 138, 116, 0.15);
        }

        .nav-link {
            font-weight: 700;
            color: var(--text-main) !important;
            margin: 0 6px;
            padding: 8px 10px !important;
            font-size: 0.95rem;
            position: relative;
            transition: color 0.25s ease;
        }

        .nav-link:hover,
        .nav-link.active {
            color: var(--primary-dark) !important;
        }

        @media (min-width: 992px) {
            .nav-link::before {
                content: '';
                position: absolute;
                bottom: 2px;
                right: 10px;
                width: 0;
                height: 3px;
                background: var(--gold-main);
                transition: width 0.3s ease;
                border-radius: 3px;
            }

            .nav-link:hover::before,
            .nav-link.active::before {
                width: calc(100% - 20px);
            }
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-link-teacher {
            color: var(--gold-dark) !important;
            background: var(--gold-light);
            border: 1px solid rgba(212, 167, 83, 0.65);
            border-radius: 50px;
            padding: 8px 18px !important;
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.25s ease;
            font-weight: 700;
            font-size: 0.92rem;
            text-decoration: none;
            white-space: nowrap;
        }

        .nav-link-teacher:hover {
            background: var(--gold-main);
            border-color: var(--gold-main);
            color: #ffffff !important;
            transform: translateY(-2px);
        }

        .btn-nav-cta {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-deep) 100%);
            color: #ffffff !important;
            padding: 8px 22px;
            min-height: 44px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.92rem;
            box-shadow: 0 8px 18px rgba(45, 138, 116, 0.24);
            transition: all 0.25s ease;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            white-space: nowrap;
        }

        .btn-nav-cta:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(45, 138, 116, 0.34);
            color: #ffffff !important;
        }

        /* =========================================
           3. HERO SECTION
           ========================================= */
        .hero-section {
            position: relative;
            padding: 132px 0 84px;
            background: radial-gradient(circle at 12% 20%, rgba(79, 178, 153, 0.14) 0%, transparent 45%),
                radial-gradient(circle at 88% 82%, rgba(212, 167, 83, 0.16) 0%, transparent 45%),
                linear-gradient(180deg, var(--primary-light) 0%, #ffffff 100%);
            overflow: hidden;
        }

        .hero-bg-anim {
            position: absolute;
            inset: 0;
            pointer-events: none;
            overflow: hidden;
        }

        .floating-shape {
            position: absolute;
            border-radius: 50%;
            filter: blur(40px);
            opacity: 0.35;
        }

        .shape-1 {
            width: 340px;
            height: 340px;
            background: var(--primary-medium);
            top: -110px;
            right: -90px;
        }

        .shape-2 {
            width: 300px;
            height: 300px;
            background: var(--gold-main);
            bottom: -100px;
            left: -80px;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 18px;
            border-radius: 50px;
            background: #ffffff;
            border: 1px solid rgba(45, 138, 116, 0.18);
            box-shadow: 0 8px 20px rgba(30, 77, 66, 0.06);
            font-weight: 800;
            font-size: 0.88rem;
            color: var(--primary-dark);
            margin-bottom: 20px;
        }

        .hero-title {
            font-size: clamp(2rem, 4.4vw, 3.55rem);
            font-weight: 900;
            line-height: 1.24;
            color: var(--primary-deep);
            margin-bottom: 18px;
        }

        .hero-title span {
            color: var(--primary-dark);
            position: relative;
        }

        .hero-subtitle {
            font-size: clamp(1rem, 1.5vw, 1.15rem);
            color: var(--text-muted);
            line-height: 1.85;
            margin-bottom: 28px;
            max-width: 560px;
        }

        .download-panel {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(45, 138, 116, 0.14);
            border-radius: 24px;
            padding: 20px;
            box-shadow: 0 14px 36px rgba(30, 77, 66, 0.06);
            max-width: 540px;
        }

        .download-group-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.88rem;
            font-weight: 800;
            color: var(--primary-deep);
            margin-bottom: 12px;
        }

        .download-group-label i {
            color: var(--gold-main);
        }

        .hero-btns-group {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .store-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 10px 16px;
            min-height: 54px;
            border-radius: 14px;
            text-decoration: none;
            transition: all 0.28s ease;
            border: 1.5px solid transparent;
        }

        .store-btn:hover {
            transform: translateY(-3px);
        }

        .store-btn-dark {
            background: var(--primary-deep);
            color: #ffffff;
            box-shadow: 0 10px 20px rgba(30, 77, 66, 0.18);
        }

        .store-btn-dark:hover {
            background: var(--primary-dark);
            color: #ffffff;
        }

        .store-btn-light {
            background: #ffffff;
            color: var(--primary-deep);
            border-color: rgba(45, 138, 116, 0.25);
            box-shadow: 0 6px 16px rgba(30, 77, 66, 0.05);
        }

        .store-btn-light:hover {
            border-color: var(--primary-dark);
            background: var(--primary-light);
            color: var(--primary-deep);
        }

        .store-btn-teacher-dark {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-medium) 100%);
            color: #ffffff;
        }

        .store-btn-teacher-dark:hover {
            background: linear-gradient(135deg, var(--primary-deep) 0%, var(--primary-dark) 100%);
            color: #ffffff;
        }

        .store-btn-teacher-light {
            background: var(--gold-light);
            color: var(--primary-deep);
            border-color: rgba(212, 167, 83, 0.5);
        }

        .store-btn-teacher-light:hover {
            background: #f9ebd0;
            border-color: var(--gold-main);
            color: var(--primary-deep);
        }

        .store-btn-icon {
            font-size: 1.45rem;
            flex-shrink: 0;
        }

        .store-btn-text {
            display: flex;
            flex-direction: column;
            text-align: right;
            line-height: 1.15;
        }

        .store-btn-small {
            font-size: 0.7rem;
            opacity: 0.85;
            font-weight: 600;
        }

        .store-btn-big {
            font-size: 0.92rem;
            font-weight: 800;
        }

        .teacher-separator {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.85rem;
            font-weight: 800;
            color: var(--text-muted);
            margin: 18px 0 12px;
        }

        .teacher-separator::after {
            content: '';
            flex: 1;
            height: 1px;
            background: rgba(45, 138, 116, 0.16);
        }

        .hero-apply-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.92rem;
            color: var(--text-muted);
            margin-top: 18px;
            transition: color 0.25s ease;
        }

        .hero-apply-link span {
            color: var(--gold-dark);
            text-decoration: underline;
            text-underline-offset: 4px;
        }

        .hero-apply-link:hover span {
            color: var(--primary-dark);
        }

        .hero-image-wrapper {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 8px 6px 14px;
            width: 100%;
        }

        .hero-image-wrapper::before {
            content: '';
            position: absolute;
            top: 56px;
            width: min(380px, 90%);
            height: calc(100% - 76px);
            border-radius: 48px;
            background: radial-gradient(circle at 30% 25%, rgba(45, 138, 116, 0.22) 0%, transparent 62%),
                radial-gradient(circle at 75% 80%, rgba(212, 167, 83, 0.25) 0%, transparent 62%);
            filter: blur(18px);
            z-index: 0;
            pointer-events: none;
        }

        /* Glassmorphic Top Pill Switcher */
        .phone-mode-switcher {
            position: relative;
            z-index: 12;
            display: inline-grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            align-items: center;
            padding: 4px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.84);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(45, 138, 116, 0.18);
            box-shadow: 0 10px 26px rgba(30, 77, 66, 0.09);
            margin-bottom: 18px;
            min-width: 248px;
        }

        .phone-switcher-indicator {
            position: absolute;
            top: 4px;
            bottom: 4px;
            right: 4px;
            width: calc(50% - 4px);
            border-radius: 999px;
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-deep) 100%);
            box-shadow: 0 6px 16px rgba(45, 138, 116, 0.28);
            transition: transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
            z-index: 0;
            pointer-events: none;
        }

        .phone-mode-switcher[data-active="teacher"] .phone-switcher-indicator {
            transform: translateX(-100%);
        }

        .phone-switch-btn {
            position: relative;
            z-index: 1;
            border: none;
            background: transparent;
            color: var(--primary-deep);
            font-family: inherit;
            font-size: 0.84rem;
            font-weight: 800;
            padding: 8px 16px;
            min-height: 38px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            transition: color 0.3s ease;
            white-space: nowrap;
        }

        .phone-switch-btn.is-active {
            color: #ffffff;
        }

        .phone-switch-btn:focus-visible {
            outline: 2px solid var(--gold-main);
            outline-offset: 2px;
        }

        /* 3D Dual-Phone Interactive Stage */
        .dual-phone-stage {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 440px;
            height: 608px;
            perspective: 1400px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }

        .phone-device {
            position: absolute;
            top: 0;
            left: calc(50% - 122px);
            width: 312px;
            padding: 9px;
            border-radius: 44px;
            background: linear-gradient(145deg, #273e37 0%, #101f1b 45%, #1c312b 100%);
            box-shadow:
                0 28px 64px rgba(15, 41, 34, 0.28),
                0 12px 24px rgba(15, 41, 34, 0.14),
                inset 0 0 0 1.5px rgba(255, 255, 255, 0.18),
                inset 0 0 0 3px rgba(0, 0, 0, 0.35);
            transform-style: preserve-3d;
            will-change: transform, opacity;
            transition:
                transform 0.65s cubic-bezier(0.22, 1, 0.36, 1),
                opacity 0.55s ease,
                box-shadow 0.55s ease;
        }

        /* Realistic Side Hardware Buttons */
        .phone-device::before {
            content: '';
            position: absolute;
            left: -3px;
            top: 102px;
            width: 3px;
            height: 34px;
            border-radius: 3px 0 0 3px;
            background: linear-gradient(180deg, #355249, #152621);
            box-shadow: 0 42px 0 #1f352f, 0 -28px 0 -0.5px #233a33;
        }

        .phone-device::after {
            content: '';
            position: absolute;
            right: -3px;
            top: 136px;
            width: 3px;
            height: 50px;
            border-radius: 0 3px 3px 0;
            background: linear-gradient(180deg, #355249, #152621);
        }

        /* Front Active Phone */
        .phone-device.is-front {
            z-index: 10;
            transform: translateX(0) translateY(0) scale(1) rotateY(0deg);
            opacity: 1;
            cursor: default;
            pointer-events: auto;
        }

        /* Peeking Background Phone */
        .phone-device.is-back {
            z-index: 4;
            transform: translateX(-82px) translateY(22px) scale(0.86) rotateY(10deg);
            opacity: 0.92;
            cursor: pointer;
            pointer-events: auto;
            box-shadow:
                0 20px 44px rgba(15, 41, 34, 0.2),
                inset 0 0 0 1.5px rgba(255, 255, 255, 0.16);
        }

        .phone-device.is-back:hover {
            transform: translateX(-90px) translateY(15px) scale(0.89) rotateY(6deg);
            opacity: 0.98;
            box-shadow:
                0 26px 56px rgba(15, 41, 34, 0.26),
                inset 0 0 0 1.5px rgba(212, 167, 83, 0.45);
        }

        .phone-device.is-back:focus-visible {
            outline: 3px solid var(--gold-main);
            outline-offset: 4px;
        }

        /* Floating Peeking Edge Badge */
        .phone-peek-badge {
            position: absolute;
            top: 50%;
            left: -14px;
            transform: translateY(-50%) scale(0.92);
            z-index: 20;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 12px;
            border-radius: 999px;
            background: linear-gradient(135deg, var(--gold-main) 0%, var(--gold-dark) 100%);
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 800;
            white-space: nowrap;
            box-shadow: 0 10px 24px rgba(179, 137, 63, 0.42);
            border: 2px solid #ffffff;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.35s ease, transform 0.35s ease;
        }

        .phone-device.is-back .phone-peek-badge {
            opacity: 1;
            transform: translateY(-50%) scale(1);
        }

        .phone-device.is-back:hover .phone-peek-badge {
            transform: translateY(-50%) scale(1.06);
        }

        /* Inner Screen (Non-Interactive Showcase) */
        .phone-screen {
            background: #f6faf9;
            border-radius: 36px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 556px;
            direction: rtl;
            text-align: right;
            border: 1px solid rgba(0, 0, 0, 0.35);
            pointer-events: none;
            user-select: none;
            -webkit-user-select: none;
        }

        /* iOS Status Bar + Dynamic Island */
        .phone-status-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            direction: ltr;
            padding: 8px 16px 5px;
            background: #ffffff;
            flex-shrink: 0;
        }

        .phone-time {
            font-size: 0.65rem;
            font-weight: 800;
            color: #122620;
            width: 44px;
            text-align: left;
        }

        .phone-dynamic-island {
            width: 78px;
            height: 18px;
            border-radius: 999px;
            background: #0d1614;
            position: relative;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.08);
            flex-shrink: 0;
        }

        .phone-dynamic-island::after {
            content: '';
            position: absolute;
            right: 7px;
            top: 50%;
            transform: translateY(-50%);
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: radial-gradient(circle at 35% 35%, #2f6f62, #091311 70%);
            border: 1px solid rgba(255, 255, 255, 0.14);
        }

        .phone-status-icons {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 4px;
            font-size: 0.58rem;
            color: #122620;
            width: 44px;
        }

        /* Shared App Screen Body */
        .app-ui-body {
            padding: 6px 11px 8px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex: 1 1 auto;
            background: linear-gradient(180deg, #ffffff 0%, #f6faf9 18%, #f6faf9 100%);
            overflow: hidden;
        }

        /* Shared Header */
        .app-top-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            padding-bottom: 2px;
        }

        .app-header-user {
            display: flex;
            align-items: center;
            gap: 7px;
            min-width: 0;
        }

        .app-menu-btn {
            width: 28px;
            height: 28px;
            border-radius: 9px;
            background: linear-gradient(135deg, #2d8a74 0%, #1e6e5b 100%);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(45, 138, 116, 0.24);
        }

        .app-menu-btn.is-soft {
            background: #eef6f4;
            color: var(--primary-deep);
            border: 1px solid rgba(45, 138, 116, 0.16);
            box-shadow: none;
        }

        .app-user-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 1.5px solid rgba(45, 138, 116, 0.35);
            overflow: hidden;
            flex-shrink: 0;
            background: var(--primary-light);
        }

        .app-user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center top;
            display: block;
        }

        .app-user-greeting {
            line-height: 1.2;
            min-width: 0;
        }

        .app-greeting-sub {
            display: block;
            font-size: 0.54rem;
            font-weight: 600;
            color: var(--text-muted);
        }

        .app-greeting-name {
            display: block;
            font-size: 0.68rem;
            font-weight: 800;
            color: var(--primary-deep);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .app-bell-btn {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #f1f6f4;
            border: 1px solid rgba(45, 138, 116, 0.14);
            color: var(--primary-deep);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            position: relative;
            flex-shrink: 0;
        }

        .app-bell-dot {
            position: absolute;
            top: 5px;
            right: 6px;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #ef4444;
            border: 1.5px solid #ffffff;
        }

        /* Student App: 2 Stat Cards */
        .app-stats-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 6px;
        }

        .app-stat-pill {
            background: #ffffff;
            border: 1px solid rgba(45, 138, 116, 0.13);
            border-radius: 12px;
            padding: 7px 8px;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 3px 10px rgba(30, 77, 66, 0.04);
        }

        .app-stat-pill.is-gold {
            background: #fffdf7;
            border-color: rgba(212, 167, 83, 0.3);
        }

        .app-stat-ico {
            width: 24px;
            height: 24px;
            border-radius: 8px;
            background: var(--primary-light);
            color: var(--primary-dark);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.66rem;
            flex-shrink: 0;
        }

        .app-stat-pill.is-gold .app-stat-ico {
            background: var(--gold-light);
            color: var(--gold-dark);
        }

        .app-stat-meta {
            line-height: 1.2;
            min-width: 0;
        }

        .app-stat-label {
            display: block;
            font-size: 0.52rem;
            font-weight: 600;
            color: var(--text-muted);
            white-space: nowrap;
        }

        .app-stat-val {
            display: block;
            font-size: 0.66rem;
            font-weight: 800;
            color: var(--primary-deep);
            white-space: nowrap;
        }

        /* Student App: Rich Cream / Gold-Emerald Promo Banner */
        .app-brand-banner {
            background: linear-gradient(135deg, #fdf6e4 0%, #f1faf6 58%, #e4f5ee 100%);
            border: 1px solid rgba(212, 167, 83, 0.42);
            border-radius: 15px;
            padding: 11px 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 6px 16px rgba(30, 77, 66, 0.06);
        }

        .app-brand-banner::before {
            content: '';
            position: absolute;
            top: -18px;
            left: -18px;
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: rgba(212, 167, 83, 0.2);
        }

        .app-brand-copy {
            position: relative;
            z-index: 1;
            min-width: 0;
        }

        .app-brand-url {
            display: inline-block;
            font-size: 0.52rem;
            font-weight: 800;
            color: var(--gold-dark);
            background: rgba(255, 255, 255, 0.85);
            border: 1px solid rgba(212, 167, 83, 0.35);
            padding: 1px 7px;
            border-radius: 99px;
            margin-bottom: 4px;
            direction: ltr;
        }

        .app-brand-title {
            display: block;
            font-size: 0.84rem;
            font-weight: 900;
            color: var(--primary-deep);
            line-height: 1.25;
        }

        .app-brand-sub {
            display: block;
            font-size: 0.6rem;
            font-weight: 700;
            color: var(--primary-dark);
            margin-top: 2px;
        }

        .app-brand-logo-box {
            position: relative;
            z-index: 1;
            width: 46px;
            height: 46px;
            border-radius: 14px;
            background: #ffffff;
            border: 1.5px solid rgba(212, 167, 83, 0.45);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 6px;
            flex-shrink: 0;
            box-shadow: 0 6px 14px rgba(30, 77, 66, 0.08);
        }

        .app-brand-logo-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .app-promo-dots {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            margin-top: -2px;
        }

        .app-promo-dots span {
            width: 5px;
            height: 5px;
            border-radius: 99px;
            background: rgba(45, 138, 116, 0.24);
        }

        .app-promo-dots span.is-active {
            width: 15px;
            background: var(--primary-dark);
        }

        /* Shared Section Headings */
        .app-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 5px;
        }

        .app-section-title {
            font-size: 0.7rem;
            font-weight: 800;
            color: var(--primary-deep);
        }

        .app-section-more {
            font-size: 0.58rem;
            font-weight: 700;
            color: var(--primary-dark);
        }

        /* Student App: Learning Tracks (3 Pastel Tiles) */
        .app-tracks-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 6px;
        }

        .app-track-tile {
            border-radius: 12px;
            padding: 9px 5px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
        }

        .app-track-tile.tile-mint {
            background: #e6f7f1;
            color: #1f7a5c;
        }

        .app-track-tile.tile-teal {
            background: #e5f5f7;
            color: #1e6e7d;
        }

        .app-track-tile.tile-lavender {
            background: #f1ecfb;
            color: #5b4394;
        }

        .app-track-ico {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.65rem;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .app-track-name {
            font-size: 0.56rem;
            font-weight: 800;
            color: var(--primary-deep);
            line-height: 1.25;
        }

        /* Student App: Featured Teachers */
        .app-teachers-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 7px;
        }

        .app-teacher-card {
            background: #ffffff;
            border: 1px solid rgba(45, 138, 116, 0.14);
            border-radius: 13px;
            padding: 8px 7px;
            box-shadow: 0 4px 12px rgba(30, 77, 66, 0.04);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 5px;
        }

        .app-teacher-ava {
            position: relative;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid var(--primary-light);
            box-shadow: 0 4px 10px rgba(30, 77, 66, 0.1);
            flex-shrink: 0;
        }

        .app-teacher-ava img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            object-position: center top;
            display: block;
        }

        .app-teacher-online {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #16a34a;
            border: 1.5px solid #ffffff;
        }

        .app-teacher-name {
            display: block;
            font-size: 0.61rem;
            font-weight: 800;
            color: var(--primary-deep);
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        .app-teacher-rate {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            font-size: 0.58rem;
            font-weight: 800;
            color: var(--primary-deep);
        }

        .app-teacher-rate i {
            color: #f59e0b;
            font-size: 0.56rem;
        }

        .app-book-btn {
            width: 100%;
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-deep) 100%);
            color: #ffffff;
            border-radius: 999px;
            padding: 4px 8px;
            font-size: 0.56rem;
            font-weight: 800;
            line-height: 1.2;
        }

        /* Teacher App: Dark Emerald Banner */
        .teacher-hero-banner {
            background: linear-gradient(135deg, #1a4d2e 0%, #1d5d46 58%, #133b27 100%);
            border-radius: 16px;
            padding: 14px 13px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 22px rgba(26, 77, 46, 0.24);
        }

        .teacher-hero-banner::after {
            content: '';
            position: absolute;
            top: -22px;
            left: -22px;
            width: 86px;
            height: 86px;
            border-radius: 50%;
            background: rgba(212, 167, 83, 0.18);
        }

        .teacher-banner-title {
            position: relative;
            z-index: 1;
            display: block;
            font-size: 0.8rem;
            font-weight: 900;
            line-height: 1.3;
            margin-bottom: 4px;
        }

        .teacher-banner-sub {
            position: relative;
            z-index: 1;
            display: block;
            font-size: 0.58rem;
            color: rgba(255, 255, 255, 0.86);
            font-weight: 600;
            margin-bottom: 10px;
        }

        .teacher-banner-cta {
            position: relative;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: linear-gradient(135deg, var(--gold-main), var(--gold-dark));
            color: #ffffff;
            border-radius: 999px;
            padding: 5px 13px;
            font-size: 0.6rem;
            font-weight: 800;
            box-shadow: 0 4px 12px rgba(212, 167, 83, 0.35);
        }

        /* Teacher App: Availability & Rating Card */
        .teacher-status-card {
            background: #ffffff;
            border: 1px solid rgba(45, 138, 116, 0.15);
            border-radius: 15px;
            padding: 11px 12px;
            box-shadow: 0 5px 14px rgba(30, 77, 66, 0.05);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .teacher-avail-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .teacher-avail-label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.7rem;
            font-weight: 800;
            color: var(--primary-deep);
        }

        .teacher-avail-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #16a34a;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.18);
        }

        .teacher-toggle-switch {
            width: 38px;
            height: 20px;
            border-radius: 999px;
            background: linear-gradient(135deg, #2d8a74, #16a34a);
            position: relative;
            box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.15);
            flex-shrink: 0;
        }

        .teacher-toggle-switch::after {
            content: '';
            position: absolute;
            top: 2px;
            left: 2px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #ffffff;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }

        .teacher-rating-row-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            padding-top: 9px;
            border-top: 1px dashed rgba(45, 138, 116, 0.18);
        }

        .teacher-rating-label {
            font-size: 0.63rem;
            font-weight: 700;
            color: var(--text-muted);
        }

        .teacher-rating-score {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.72rem;
            font-weight: 900;
            color: var(--primary-deep);
        }

        .teacher-rating-stars {
            color: #f59e0b;
            font-size: 0.6rem;
            display: inline-flex;
            gap: 1.5px;
        }

        /* Teacher App: Recent Calls (4 Circular Student Avatars) */
        .teacher-recent-card {
            background: #ffffff;
            border: 1px solid rgba(45, 138, 116, 0.13);
            border-radius: 15px;
            padding: 10px 10px 11px;
            box-shadow: 0 4px 12px rgba(30, 77, 66, 0.04);
        }

        .recent-students-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 6px;
            margin-top: 4px;
        }

        .recent-student-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            text-align: center;
        }

        .recent-student-ava {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid var(--primary-light);
            box-shadow: 0 4px 10px rgba(30, 77, 66, 0.1);
            overflow: hidden;
            background: var(--primary-light);
        }

        .recent-student-ava img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center top;
            display: block;
        }

        .recent-student-name {
            font-size: 0.54rem;
            font-weight: 800;
            color: var(--primary-deep);
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        /* Bottom Navigation Bars + Home Indicator */
        .app-bottom-nav {
            background: #ffffff;
            border-top: 1px solid rgba(30, 77, 66, 0.08);
            padding: 5px 6px 3px;
            display: grid;
            gap: 2px;
            flex-shrink: 0;
        }

        .app-bottom-nav.nav-cols-6 {
            grid-template-columns: repeat(6, minmax(0, 1fr));
        }

        .app-bottom-nav.nav-cols-5 {
            grid-template-columns: repeat(5, minmax(0, 1fr));
        }

        .app-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            padding: 4px 1px;
            border-radius: 9px;
            color: #8ba39d;
            font-size: 0.47rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .app-nav-item i {
            font-size: 0.68rem;
        }

        .app-nav-item.is-active {
            background: var(--primary-light);
            color: var(--primary-dark);
        }

        .phone-home-indicator-wrap {
            background: #ffffff;
            padding: 4px 0 6px;
            display: flex;
            justify-content: center;
            flex-shrink: 0;
        }

        .phone-home-indicator {
            width: 98px;
            height: 4px;
            border-radius: 999px;
            background: rgba(18, 38, 32, 0.22);
        }

        /* =========================================
           4. STATS SECTION
           ========================================= */
        .stats-section {
            position: relative;
            background: linear-gradient(135deg, var(--primary-deep) 0%, var(--primary-dark) 55%, #24725f 100%);
            padding: 64px 0;
            color: #ffffff;
            overflow: hidden;
        }

        .stats-bg-pattern {
            position: absolute;
            inset: 0;
            opacity: 0.08;
            background-image: radial-gradient(#ffffff 1.2px, transparent 1.2px);
            background-size: 24px 24px;
            pointer-events: none;
        }

        .stat-item {
            position: relative;
            z-index: 1;
            text-align: center;
            padding: 24px 16px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            backdrop-filter: blur(8px);
            height: 100%;
            transition: transform 0.3s ease, background 0.3s ease;
        }

        .stat-item:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.13);
        }

        .stat-icon {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            margin: 0 auto 12px;
            background: rgba(212, 167, 83, 0.2);
            color: #f6d58e;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .stat-number {
            font-size: clamp(1.9rem, 3.2vw, 2.75rem);
            font-weight: 900;
            line-height: 1.15;
            color: #ffffff;
            direction: ltr;
            display: inline-block;
            margin-bottom: 6px;
        }

        .stat-label {
            font-size: 0.95rem;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.88);
        }

        /* =========================================
           5. WHY US SECTION
           ========================================= */
        .why-section {
            padding: 88px 0;
            background: #ffffff;
        }

        .why-box {
            background: #ffffff;
            border: 1px solid var(--border-soft);
            border-radius: 24px;
            padding: 36px 26px;
            height: 100%;
            text-align: center;
            box-shadow: var(--shadow-soft);
            transition: all 0.35s ease;
            position: relative;
            overflow: hidden;
        }

        .why-box::before {
            content: '';
            position: absolute;
            top: 0;
            inset-inline: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-dark), var(--gold-main));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .why-box:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: rgba(212, 167, 83, 0.45);
        }

        .why-box:hover::before {
            opacity: 1;
        }

        .why-icon {
            width: 72px;
            height: 72px;
            margin: 0 auto 20px;
            border-radius: 20px;
            background: var(--primary-light);
            color: var(--primary-dark);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            transition: all 0.35s ease;
        }

        .why-box:hover .why-icon {
            background: var(--primary-dark);
            color: #ffffff;
            transform: scale(1.06);
        }

        /* =========================================
           6. PROMOTIONS / ADS CAROUSEL
           ========================================= */
        .promotions-section {
            background-color: var(--bg-soft);
            padding: 76px 0 64px;
            position: relative;
        }

        .ad-banner-link {
            display: block;
            text-decoration: none;
            outline: none;
            padding: 10px 8px 16px;
            height: 100%;
        }

        .ad-banner-wrapper {
            background-color: #ffffff;
            border-radius: 22px;
            overflow: hidden;
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 7;
            box-shadow: 0 14px 32px rgba(30, 77, 66, 0.08);
            border: 1px solid rgba(45, 138, 116, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.35s ease, box-shadow 0.35s ease;
        }

        .ad-banner-link:hover .ad-banner-wrapper {
            transform: translateY(-6px);
            box-shadow: 0 22px 44px rgba(30, 77, 66, 0.14);
        }

        .ad-banner-img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            background-color: #ffffff;
            transition: transform 0.5s ease;
        }

        .ad-banner-link:hover .ad-banner-img {
            transform: scale(1.02);
        }

        .ad-fallback-card {
            width: 100%;
            height: 100%;
            padding: 24px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: #ffffff;
            background: linear-gradient(135deg, var(--primary-deep), var(--primary-dark));
        }

        .ad-overlay-icon {
            position: absolute;
            bottom: 14px;
            left: 14px;
            background: #ffffff;
            color: var(--primary-dark);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
            transition: all 0.3s ease;
            z-index: 2;
        }

        .ad-banner-link:hover .ad-overlay-icon {
            background: var(--gold-main);
            color: #ffffff;
            transform: scale(1.08);
        }

        /* =========================================
           7. ELEVATED ABOUT US SECTION (#about)
           ========================================= */
        .about-section {
            padding: 96px 0;
            background: linear-gradient(180deg, var(--primary-light) 0%, #ffffff 100%);
            position: relative;
        }

        .about-intro-card {
            background: #ffffff;
            border-radius: 28px;
            padding: 38px 34px;
            border: 1px solid var(--border-soft);
            box-shadow: var(--shadow-soft);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .about-intro-lead {
            font-size: clamp(1rem, 1.4vw, 1.12rem);
            color: var(--text-main);
            font-weight: 600;
            line-height: 1.9;
            margin-bottom: 16px;
        }

        .about-intro-body {
            color: var(--text-muted);
            font-size: 0.97rem;
            line-height: 1.85;
            margin-bottom: 24px;
        }

        .about-trust-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            padding-top: 18px;
            border-top: 1px dashed rgba(45, 138, 116, 0.2);
        }

        .about-trust-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border-radius: 50px;
            background: var(--primary-light);
            color: var(--primary-deep);
            font-size: 0.85rem;
            font-weight: 700;
        }

        .about-trust-pill i {
            color: var(--gold-main);
        }

        .about-pillars-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--primary-deep);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .about-pillars-title i {
            color: var(--gold-main);
        }

        .pillar-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 22px 20px;
            border: 1px solid var(--border-soft);
            box-shadow: 0 8px 24px rgba(30, 77, 66, 0.04);
            height: 100%;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .pillar-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary-medium);
            box-shadow: 0 16px 32px rgba(30, 77, 66, 0.09);
        }

        .pillar-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: var(--primary-light);
            color: var(--primary-dark);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            transition: 0.3s ease;
        }

        .pillar-card:hover .pillar-icon {
            background: var(--primary-dark);
            color: #ffffff;
        }

        .pillar-title {
            font-size: 1.02rem;
            font-weight: 800;
            color: var(--primary-deep);
            margin: 0;
        }

        .pillar-desc {
            font-size: 0.88rem;
            color: var(--text-muted);
            margin: 0;
            line-height: 1.7;
        }

        .about-tracks-bar {
            margin-top: 22px;
            padding: 16px 20px;
            background: var(--gold-light);
            border: 1px solid rgba(212, 167, 83, 0.35);
            border-radius: 18px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
        }

        .about-track-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 13px;
            border-radius: 50px;
            background: #ffffff;
            color: var(--primary-deep);
            font-size: 0.83rem;
            font-weight: 700;
            border: 1px solid rgba(45, 138, 116, 0.16);
        }

        .about-track-chip i {
            color: var(--primary-dark);
            font-size: 0.78rem;
        }

        .mission-card {
            background: #ffffff;
            border-radius: 24px;
            padding: 30px 26px;
            border: 1px solid var(--border-soft);
            box-shadow: var(--shadow-soft);
            height: 100%;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .mission-card::before {
            content: '';
            position: absolute;
            top: 0;
            inset-inline: 0;
            height: 4px;
            background: var(--primary-dark);
        }

        .mission-card.accent-gold::before {
            background: var(--gold-main);
        }

        .mission-card.accent-medium::before {
            background: var(--primary-medium);
        }

        .mission-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-hover);
        }

        .mission-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            margin-bottom: 18px;
            background: var(--primary-light);
            color: var(--primary-dark);
        }

        .mission-card.accent-gold .mission-icon {
            background: var(--gold-light);
            color: var(--gold-dark);
        }

        .mission-card h5 {
            font-weight: 800;
            color: var(--primary-deep);
            margin-bottom: 10px;
            font-size: 1.15rem;
        }

        .mission-card p {
            color: var(--text-muted);
            margin: 0;
            font-size: 0.94rem;
            line-height: 1.8;
        }

        /* =========================================
           8. EXECUTIVE PACKAGES SECTION (#packages)
           ========================================= */
        .pricing-section {
            background: linear-gradient(180deg, #f7fbfa 0%, #eef6f4 100%);
            padding: 96px 0;
            position: relative;
        }

        /* Ensure Owl Carousel cards never clip hover shadows & keep equal heights */
        .owl-carousel .owl-stage-outer {
            padding: 16px 0 28px;
        }

        .owl-carousel .owl-stage {
            display: flex;
            align-items: stretch;
        }

        .owl-carousel .owl-item {
            display: flex;
            height: auto;
        }

        .owl-carousel .owl-item>.item {
            display: flex;
            width: 100%;
        }

        .owl-theme .owl-dots {
            margin-top: 12px !important;
        }

        .owl-theme .owl-dots .owl-dot {
            min-width: 30px;
            min-height: 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .owl-theme .owl-dots .owl-dot span {
            width: 10px;
            height: 10px;
            background: rgba(45, 138, 116, 0.28);
            transition: all 0.3s ease;
            margin: 0;
        }

        .owl-theme .owl-dots .owl-dot.active span,
        .owl-theme .owl-dots .owl-dot:hover span {
            background: var(--primary-main);
            width: 26px;
            border-radius: 10px;
        }

        .pkg-card-exec {
            width: 100%;
            background: #ffffff;
            border-radius: 26px;
            padding: 28px 24px 26px;
            position: relative;
            border: 1.5px solid rgba(45, 138, 116, 0.14);
            box-shadow: 0 12px 30px rgba(30, 77, 66, 0.06);
            transition: transform 0.32s ease, box-shadow 0.32s ease, border-color 0.32s ease;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .pkg-card-exec:hover {
            transform: translateY(-8px);
            box-shadow: 0 24px 48px rgba(30, 77, 66, 0.13);
            border-color: var(--primary-dark);
        }

        .pkg-card-exec.is-popular {
            border: 2px solid var(--primary-dark);
            box-shadow: 0 18px 42px rgba(45, 138, 116, 0.14);
        }

        .pkg-card-exec.is-vip {
            background: linear-gradient(180deg, #ffffff 0%, var(--gold-light) 100%);
            border: 2px solid var(--gold-main);
            box-shadow: 0 18px 42px rgba(212, 167, 83, 0.18);
        }

        .pkg-badges-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            min-height: 30px;
            margin-bottom: 14px;
        }

        .pkg-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.78rem;
            font-weight: 800;
            line-height: 1.2;
        }

        .pkg-pill-popular {
            background: var(--primary-dark);
            color: #ffffff;
        }

        .pkg-pill-vip {
            background: linear-gradient(135deg, var(--gold-main), var(--gold-dark));
            color: #ffffff;
        }

        .pkg-pill-discount {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
            margin-right: auto;
        }

        .pkg-header {
            text-align: center;
            margin-bottom: 20px;
        }

        .pkg-title {
            font-size: 1.3rem;
            font-weight: 900;
            color: var(--primary-deep);
            margin-bottom: 14px;
        }

        .pkg-minutes-hero {
            background: var(--primary-light);
            border: 1px solid rgba(45, 138, 116, 0.14);
            border-radius: 20px;
            padding: 18px 14px;
            text-align: center;
        }

        .is-vip .pkg-minutes-hero {
            background: rgba(255, 255, 255, 0.85);
            border-color: rgba(212, 167, 83, 0.35);
        }

        .mins-value-row {
            display: flex;
            align-items: baseline;
            justify-content: center;
            gap: 6px;
            line-height: 1;
        }

        .mins-num {
            font-size: 2.7rem;
            font-weight: 900;
            color: var(--primary-dark);
        }

        .is-vip .mins-num {
            color: var(--gold-dark);
        }

        .mins-unit {
            color: var(--text-muted);
            font-weight: 800;
            font-size: 1rem;
        }

        .pkg-bonus-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #dcfce7;
            color: #15803d;
            padding: 5px 14px;
            border-radius: 50px;
            font-size: 0.82rem;
            font-weight: 800;
            margin-top: 10px;
        }

        .pkg-total-summary {
            display: block;
            margin-top: 8px;
            font-size: 0.84rem;
            font-weight: 700;
            color: var(--text-muted);
        }

        .pkg-pricing-block {
            text-align: center;
            padding: 18px 0;
            border-bottom: 1px dashed rgba(45, 138, 116, 0.2);
            margin-bottom: 18px;
        }

        .price-old-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 6px;
            flex-wrap: wrap;
        }

        .price-old {
            text-decoration: line-through;
            color: #94a3b8;
            font-size: 1rem;
            font-weight: 700;
        }

        .price-savings-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: var(--gold-light);
            color: var(--gold-dark);
            border: 1px solid rgba(212, 167, 83, 0.45);
            padding: 2px 10px;
            border-radius: 50px;
            font-size: 0.78rem;
            font-weight: 800;
        }

        .price-current {
            display: flex;
            align-items: baseline;
            justify-content: center;
            gap: 6px;
            color: var(--primary-deep);
        }

        .price-amount {
            font-size: 2.35rem;
            font-weight: 900;
            line-height: 1.1;
        }

        .price-currency {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--primary-dark);
        }

        .price-per-unit {
            margin-top: 8px;
            font-size: 0.83rem;
            font-weight: 700;
            color: var(--text-muted);
        }

        .pkg-content {
            flex-grow: 1;
            margin-bottom: 22px;
        }

        .pkg-features-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .pkg-features-list li {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            color: var(--text-main);
            font-size: 0.92rem;
            font-weight: 600;
            margin-bottom: 11px;
            line-height: 1.55;
        }

        .pkg-features-list li:last-child {
            margin-bottom: 0;
        }

        .pkg-features-list li i {
            color: var(--primary-dark);
            font-size: 1rem;
            margin-top: 4px;
            flex-shrink: 0;
        }

        .is-vip .pkg-features-list li i {
            color: var(--gold-dark);
        }

        .pkg-action-btn {
            width: 100%;
            min-height: 50px;
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-deep) 100%);
            color: #ffffff !important;
            border: none;
            padding: 13px 20px;
            border-radius: 16px;
            font-weight: 800;
            font-size: 0.96rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.28s ease;
            text-decoration: none;
            box-shadow: 0 10px 22px rgba(45, 138, 116, 0.22);
        }

        .pkg-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 28px rgba(45, 138, 116, 0.32);
            gap: 14px;
        }

        .is-vip .pkg-action-btn {
            background: linear-gradient(135deg, var(--gold-main) 0%, var(--gold-dark) 100%);
            box-shadow: 0 10px 22px rgba(212, 167, 83, 0.28);
        }

        .is-vip .pkg-action-btn:hover {
            box-shadow: 0 14px 28px rgba(212, 167, 83, 0.4);
        }

        .empty-state-box {
            background: #ffffff;
            border: 1.5px dashed rgba(45, 138, 116, 0.28);
            border-radius: 24px;
            padding: 48px 24px;
            text-align: center;
            max-width: 600px;
            margin: 0 auto;
        }

        .empty-state-icon {
            width: 68px;
            height: 68px;
            border-radius: 20px;
            background: var(--primary-light);
            color: var(--primary-dark);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            margin-bottom: 16px;
        }

        /* =========================================
           9. UPGRADED TEACHERS SECTION (#teachers)
           ========================================= */
        .teachers-section {
            padding: 96px 0;
            background: #ffffff;
        }

        .teachers-header-bar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            margin-bottom: 2.25rem;
        }

        .teacher-card-pro {
            width: 100%;
            background: #ffffff;
            border: 1px solid var(--border-soft);
            border-radius: 24px;
            padding: 28px 22px 24px;
            text-align: center;
            box-shadow: var(--shadow-soft);
            transition: all 0.32s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            height: 100%;
            position: relative;
        }

        .teacher-card-pro:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: rgba(212, 167, 83, 0.55);
        }

        .teacher-avatar-wrap {
            position: relative;
            width: 104px;
            height: 104px;
            margin: 0 auto 16px;
        }

        .teacher-avatar-img,
        .teacher-initials-avatar {
            width: 104px;
            height: 104px;
            border-radius: 50%;
            border: 4px solid #ffffff;
            box-shadow: 0 8px 24px rgba(45, 138, 116, 0.18);
            outline: 2px solid rgba(45, 138, 116, 0.25);
        }

        .teacher-avatar-img {
            object-fit: cover;
            object-position: center top;
            display: block;
            background: var(--primary-light);
        }

        .teacher-initials-avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-medium) 100%);
            color: #ffffff;
            font-size: 1.75rem;
            font-weight: 900;
            user-select: none;
        }

        .teacher-verified-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 12px;
            border-radius: 50px;
            background: var(--gold-light);
            color: var(--gold-dark);
            border: 1px solid rgba(212, 167, 83, 0.45);
            font-size: 0.76rem;
            font-weight: 800;
            margin-bottom: 12px;
        }

        .teacher-name {
            font-size: 1.12rem;
            font-weight: 800;
            color: var(--primary-deep);
            margin-bottom: 6px;
            line-height: 1.4;
        }

        .teacher-qualification {
            font-size: 0.83rem;
            color: var(--text-muted);
            margin-bottom: 12px;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .teacher-tracks-row {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 6px;
            margin-bottom: 14px;
        }

        .teacher-track-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 12px;
            border-radius: 50px;
            background: var(--primary-light);
            color: var(--primary-dark);
            font-size: 0.8rem;
            font-weight: 700;
        }

        .teacher-track-more {
            padding: 4px 10px;
            border-radius: 50px;
            background: #eef2f7;
            color: var(--primary-deep);
            font-size: 0.78rem;
            font-weight: 800;
        }

        .teacher-meta-footer {
            margin-top: auto;
            width: 100%;
            padding-top: 14px;
            border-top: 1px dashed rgba(45, 138, 116, 0.16);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
        }

        .teacher-rating-row {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.88rem;
            font-weight: 800;
            color: var(--primary-deep);
        }

        .teacher-stars {
            color: #f59e0b;
            font-size: 0.85rem;
            display: inline-flex;
            gap: 2px;
        }

        .teacher-reviews-count {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-muted);
        }

        .teacher-exp-pill {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--primary-dark);
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .teacher-cta-strip {
            margin-top: 36px;
            padding: 28px 32px;
            border-radius: 24px;
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--gold-light) 100%);
            border: 1px solid rgba(212, 167, 83, 0.35);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .btn-gold-cta {
            background: linear-gradient(135deg, var(--gold-main) 0%, var(--gold-dark) 100%);
            color: #ffffff !important;
            padding: 12px 26px;
            min-height: 48px;
            border-radius: 50px;
            font-weight: 800;
            font-size: 0.95rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 10px 24px rgba(212, 167, 83, 0.3);
            transition: all 0.28s ease;
            white-space: nowrap;
        }

        .btn-gold-cta:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(212, 167, 83, 0.42);
            color: #ffffff !important;
        }

        /* =========================================
           10. UPGRADED TESTIMONIALS (#testimonials)
           ========================================= */
        .testimonials-section {
            background: linear-gradient(180deg, var(--bg-soft) 0%, var(--primary-light) 100%);
            padding: 96px 0;
            position: relative;
        }

        .testimonial-card {
            background: #ffffff;
            border-radius: 24px;
            padding: 32px 26px 28px;
            box-shadow: var(--shadow-soft);
            position: relative;
            height: 100%;
            display: flex;
            flex-direction: column;
            border: 1px solid var(--border-soft);
            border-top: 4px solid var(--primary-dark);
            transition: all 0.32s ease;
        }

        .testimonial-card.accent-gold {
            border-top-color: var(--gold-main);
        }

        .testimonial-card.accent-medium {
            border-top-color: var(--primary-medium);
        }

        .testimonial-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
        }

        .testimonial-top {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 18px;
        }

        .testimonial-initials {
            width: 58px;
            height: 58px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 1.15rem;
            color: #ffffff;
            flex-shrink: 0;
            box-shadow: 0 8px 18px rgba(30, 77, 66, 0.16);
        }

        .initials-gold {
            background: linear-gradient(135deg, var(--gold-main), var(--gold-dark));
        }

        .initials-emerald {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary-deep));
        }

        .initials-teal {
            background: linear-gradient(135deg, var(--primary-medium), var(--primary-dark));
        }

        .testimonial-role-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 11px;
            border-radius: 50px;
            background: var(--primary-light);
            color: var(--primary-dark);
            font-size: 0.78rem;
            font-weight: 700;
            margin-top: 4px;
        }

        .quote-icon {
            font-size: 2rem;
            color: rgba(45, 138, 116, 0.15);
            position: absolute;
            top: 24px;
            left: 24px;
        }

        .stars {
            color: #f59e0b;
            font-size: 0.92rem;
            margin-bottom: 14px;
            display: flex;
            gap: 3px;
        }

        .testimonial-text {
            color: var(--text-muted);
            font-size: 0.95rem;
            line-height: 1.85;
            margin: 0;
            flex-grow: 1;
        }

        /* =========================================
           11. CONTACT SECTION (#contact)
           ========================================= */
        .contact-section {
            padding: 96px 0;
            background: #ffffff;
        }

        .contact-info-box {
            padding: 30px 26px;
            border-radius: 24px;
            background: var(--primary-light);
            border: 1px solid rgba(45, 138, 116, 0.14);
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
        }

        .contact-item:last-child {
            margin-bottom: 0;
        }

        .contact-icon {
            width: 52px;
            height: 52px;
            background: #ffffff;
            color: var(--primary-dark);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
            box-shadow: 0 8px 18px rgba(30, 77, 66, 0.08);
        }

        .contact-link {
            color: var(--primary-deep);
            font-weight: 700;
            text-decoration: none;
            transition: color 0.25s ease;
            display: inline-block;
            word-break: break-word;
        }

        .contact-link:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .contact-form {
            background: #ffffff;
            padding: 38px 34px;
            border-radius: 26px;
            box-shadow: 0 20px 55px rgba(30, 77, 66, 0.07);
            border: 1px solid var(--border-soft);
        }

        .contact-form .form-label {
            font-weight: 700;
            font-size: 0.9rem;
            color: var(--primary-deep);
            margin-bottom: 6px;
        }

        .contact-form .form-control {
            padding: 13px 18px;
            min-height: 48px;
            border-radius: 14px;
            border: 1.5px solid #e2ece9;
            background-color: #fbfdfd;
            font-size: 0.95rem;
            color: var(--primary-deep);
            transition: all 0.25s ease;
        }

        .contact-form .form-control:focus {
            background-color: #ffffff;
            border-color: var(--primary-main);
            box-shadow: 0 0 0 4px rgba(45, 138, 116, 0.12);
        }

        .contact-form .form-control.is-invalid {
            border-color: #dc2626;
        }

        .btn-submit {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-deep) 100%);
            color: #ffffff;
            padding: 14px 36px;
            min-height: 52px;
            border-radius: 50px;
            font-weight: 800;
            font-size: 1rem;
            border: none;
            transition: all 0.28s ease;
            width: 100%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 10px 24px rgba(45, 138, 116, 0.22);
        }

        .btn-submit:hover:not(:disabled) {
            background: linear-gradient(135deg, var(--gold-main) 0%, var(--gold-dark) 100%);
            transform: translateY(-2px);
            box-shadow: 0 14px 28px rgba(212, 167, 83, 0.34);
        }

        .btn-submit:disabled {
            opacity: 0.72;
            cursor: not-allowed;
        }

        /* =========================================
           12. MEGA FOOTER
           ========================================= */
        footer {
            background: linear-gradient(180deg, #12332b 0%, #0d2620 100%);
            color: #ecf0f1;
            padding: 76px 0 30px;
            font-size: 0.95rem;
        }

        .footer-logo {
            height: 64px;
            width: auto;
            margin-bottom: 18px;
        }

        .footer-desc {
            color: #c4d6d1;
            margin-bottom: 24px;
            line-height: 1.85;
            max-width: 95%;
        }

        .footer-title {
            color: var(--gold-main);
            font-weight: 800;
            margin-bottom: 22px;
            font-size: 1.08rem;
            position: relative;
            padding-bottom: 10px;
        }

        .footer-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 38px;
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
            margin-bottom: 11px;
        }

        .footer-links a {
            text-decoration: none;
            color: #d6e4e0;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 32px;
        }

        .footer-links a:hover {
            color: var(--gold-main);
            transform: translateX(-4px);
        }

        .footer-links a i {
            font-size: 0.75rem;
            color: var(--gold-main);
        }

        .social-icons {
            display: flex;
            align-items: center;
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
            transition: all 0.25s ease;
            font-size: 1.1rem;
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
            min-height: 48px;
            padding: 10px 18px 10px 54px;
            border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            font-size: 0.92rem;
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
            top: 4px;
            left: 4px;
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

        .newsletter-feedback {
            margin-top: 10px;
            font-size: 0.84rem;
            font-weight: 700;
            min-height: 20px;
        }

        .footer-bottom {
            margin-top: 52px;
            padding-top: 24px;
            border-top: 1px solid rgba(255, 255, 255, 0.12);
            color: #9cb5ae;
            font-size: 0.9rem;
        }

        /* =========================================
           13. ULTRA-STRONG RESPONSIVE MEDIA QUERIES
           ========================================= */
        @media (max-width: 991.98px) {
            .navbar-collapse {
                background: #ffffff;
                padding: 20px;
                border-radius: 22px;
                margin-top: 14px;
                box-shadow: 0 22px 48px rgba(30, 77, 66, 0.16);
                border: 1px solid var(--border-soft);
                text-align: center;
            }

            .nav-link {
                padding: 11px 12px !important;
                margin: 2px 0;
                border-bottom: 1px solid #f1f6f4;
                font-size: 1rem;
                min-height: 44px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .nav-item:last-child .nav-link {
                border-bottom: none;
            }

            .nav-actions {
                flex-direction: column;
                width: 100%;
                margin-top: 14px;
                gap: 10px;
            }

            .nav-link-teacher,
            .btn-nav-cta {
                width: 100%;
            }

            .hero-section {
                padding: 108px 0 60px;
                text-align: center;
            }

            .hero-subtitle {
                margin-inline: auto;
            }

            .download-panel {
                margin-inline: auto;
                text-align: center;
            }

            .download-group-label,
            .teacher-separator {
                justify-content: center;
            }

            .teacher-separator::after {
                display: none;
            }

            .hero-image-wrapper {
                margin-top: 20px;
                padding: 8px 4px 12px;
            }

            .dual-phone-stage {
                max-width: 390px;
                height: 560px;
            }

            .phone-device {
                width: 282px;
                left: calc(50% - 114px);
            }

            .phone-screen {
                height: 518px;
            }

            .phone-device.is-back {
                transform: translateX(-62px) translateY(18px) scale(0.85) rotateY(8deg);
            }

            .phone-device.is-back:hover {
                transform: translateX(-68px) translateY(14px) scale(0.87) rotateY(6deg);
            }

            .teachers-header-bar {
                justify-content: center;
                text-align: center;
            }

            .teacher-cta-strip {
                justify-content: center;
                text-align: center;
                padding: 24px 20px;
            }
        }

        @media (max-width: 575.98px) {
            .hero-section {
                padding: 96px 0 48px;
            }

            .phone-mode-switcher {
                min-width: 232px;
                margin-bottom: 14px;
            }

            .phone-switch-btn {
                font-size: 0.78rem;
                padding: 7px 12px;
            }

            .dual-phone-stage {
                max-width: 328px;
                height: 520px;
            }

            .phone-device {
                width: 254px;
                left: calc(50% - 110px);
                padding: 7px;
                border-radius: 38px;
            }

            .phone-screen {
                height: 486px;
                border-radius: 31px;
            }

            .phone-device.is-back {
                transform: translateX(-36px) translateY(14px) scale(0.84) rotateY(6deg);
            }

            .phone-device.is-back:hover {
                transform: translateX(-38px) translateY(12px) scale(0.85) rotateY(4deg);
            }

            .phone-peek-badge {
                left: -8px;
                padding: 5px 9px;
                font-size: 0.64rem;
            }

            .app-ui-body {
                padding: 5px 8px 6px;
                gap: 6px;
            }

            .app-teacher-card {
                padding: 6px 5px;
            }

            .app-teacher-ava,
            .recent-student-ava {
                width: 34px;
                height: 34px;
            }

            .download-panel {
                padding: 16px 14px;
                border-radius: 20px;
            }

            .hero-btns-group {
                grid-template-columns: 1fr;
            }

            .store-btn {
                width: 100%;
                justify-content: center;
            }

            .why-section,
            .about-section,
            .pricing-section,
            .teachers-section,
            .testimonials-section,
            .contact-section {
                padding: 64px 0;
            }

            .about-intro-card,
            .contact-form,
            .contact-info-box {
                padding: 24px 18px;
                border-radius: 20px;
            }

            .pkg-card-exec {
                padding: 24px 18px;
                border-radius: 22px;
            }

            .mins-num {
                font-size: 2.3rem;
            }

            .price-amount {
                font-size: 2rem;
            }

            .stats-section {
                padding: 48px 0;
            }

            .stat-item {
                padding: 18px 12px;
            }

            .ad-banner-wrapper {
                border-radius: 16px;
            }
        }
    </style>
</head>

<body>
    {{-- =========================================
    NAVBAR
    ========================================= --}}
    <nav class="navbar navbar-expand-lg fixed-top" id="mainNavbar">
        <div class="container">
            <a class="navbar-brand" href="#top" aria-label="ورتل - الصفحة الرئيسية">
                <img src="{{ asset('images/mainlogo.png') }}" alt="شعار تطبيق ورتل">
                <span class="navbar-brand-text">ورتل</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="فتح القائمة الرئيسية">
                <i class="fa-solid fa-bars-staggered"></i>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link active" href="#top">الرئيسية</a></li>
                    <li class="nav-item"><a class="nav-link" href="#about">من نحن</a></li>
                    <li class="nav-item"><a class="nav-link" href="#why-us">لماذا ورتل</a></li>
                    <li class="nav-item"><a class="nav-link" href="#packages">الباقات</a></li>
                    <li class="nav-item"><a class="nav-link" href="#teachers">المعلمون</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">تواصل معنا</a></li>
                </ul>

                <div class="nav-actions">
                    <a href="{{ route('teacher.index') }}" class="nav-link-teacher">
                        <i class="fa-solid fa-chalkboard-user"></i>
                        <span>انضم كمعلم</span>
                    </a>
                    <a href="#download-app" class="btn-nav-cta">
                        <span>حمل التطبيق</span>
                        <i class="fa-solid fa-arrow-down-long"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    {{-- =========================================
    HERO SECTION
    ========================================= --}}
    <section id="top" class="hero-section d-flex align-items-center">
        <div class="hero-bg-anim">
            <div class="floating-shape shape-1"></div>
            <div class="floating-shape shape-2"></div>
        </div>

        <div class="container position-relative">
            <div class="row align-items-center gy-5">
                <div class="col-lg-6">
                    <div data-aos="fade-up" data-aos-delay="0">
                        <div class="hero-badge">
                            <i class="fa-solid fa-star text-warning"></i>
                            <span>منصة تعليم القرآن الكريم الرائدة</span>
                        </div>
                    </div>

                    <h1 class="hero-title" data-aos="fade-up" data-aos-delay="120">
                        احفظ القرآن الكريم<br>
                        <span>بإتقان وسند متصل</span>
                    </h1>

                    <p class="hero-subtitle" data-aos="fade-up" data-aos-delay="220">
                        ابدأ رحلتك مع كتاب الله الآن برفقة نخبة من المعلمين والمعلمات المجازين بالسند المتصل، عبر جلسات
                        مباشرة بالصوت والصورة تناسب وقتك ومستواك.
                    </p>

                    <div id="download-app" class="download-panel" data-aos="fade-up" data-aos-delay="300">
                        <div class="download-group-label">
                            <i class="fa-solid fa-mobile-screen-button"></i>
                            <span>تطبيق الطالب — ابدأ رحلتك الآن</span>
                        </div>
                        <div class="hero-btns-group">
                            <a href="https://apps.apple.com/eg/app/wartil-%D9%88%D8%B1%D8%AA-%D9%84/id6833256285"
                                class="store-btn store-btn-dark" aria-label="تطبيق الطالب على App Store">
                                <i class="fab fa-apple store-btn-icon"></i>
                                <div class="store-btn-text">
                                    <span class="store-btn-small">Download on the</span>
                                    <span class="store-btn-big">App Store</span>
                                </div>
                            </a>
                            <a href="https://play.google.com/store/apps/details?id=com.wartilstudent.app"
                                class="store-btn store-btn-light" aria-label="تطبيق الطالب على Google Play">
                                <i class="fab fa-google-play store-btn-icon text-success"></i>
                                <div class="store-btn-text">
                                    <span class="store-btn-small">GET IT ON</span>
                                    <span class="store-btn-big">Google Play</span>
                                </div>
                            </a>
                        </div>

                        <div class="teacher-separator">
                            <i class="fa-solid fa-user-tie"></i>
                            <span>نسخة المعلمين</span>
                        </div>

                        <div class="hero-btns-group">
                            <a href="#download-app" class="store-btn store-btn-teacher-dark"
                                aria-label="تطبيق المعلم على App Store">
                                <i class="fab fa-apple store-btn-icon"></i>
                                <div class="store-btn-text">
                                    <span class="store-btn-small">تطبيق المعلم</span>
                                    <span class="store-btn-big">App Store</span>
                                </div>
                            </a>
                            <a href="https://play.google.com/store/apps/details?id=com.wartilteacher.app&pli=1"
                                class="store-btn store-btn-teacher-light" aria-label="تطبيق المعلم على Google Play">
                                <i class="fab fa-google-play store-btn-icon"></i>
                                <div class="store-btn-text">
                                    <span class="store-btn-small">تطبيق المعلم</span>
                                    <span class="store-btn-big">Google Play</span>
                                </div>
                            </a>
                        </div>
                    </div>

                    <div data-aos="fade-up" data-aos-delay="380">
                        <a href="{{ route('teacher.index') }}" class="hero-apply-link">
                            هل ترغب في الانضمام لفريقنا التعليمي؟
                            <span>قدم طلبك الآن <i class="fa-solid fa-arrow-left ms-1"></i></span>
                        </a>
                    </div>
                </div>

                <div class="col-lg-6 text-center" data-aos="zoom-in" data-aos-duration="900" data-aos-delay="180">
                    <div class="hero-image-wrapper">
                        {{-- Sleek Glassmorphic Pill Switcher --}}
                        <div class="phone-mode-switcher" id="phoneModeSwitcher" data-active="student" role="tablist"
                            aria-label="تبديل معاينة التطبيق بين الطالب والمعلم">
                            <span class="phone-switcher-indicator" aria-hidden="true"></span>
                            <button type="button" class="phone-switch-btn is-active" data-target="student"
                                role="tab" aria-selected="true">
                                <i class="fa-solid fa-user-graduate"></i>
                                <span>تطبيق الطالب</span>
                            </button>
                            <button type="button" class="phone-switch-btn" data-target="teacher"
                                role="tab" aria-selected="false">
                                <i class="fa-solid fa-chalkboard-user"></i>
                                <span>تطبيق المعلم</span>
                            </button>
                        </div>

                        {{-- 3D Interactive Dual-Phone Stage --}}
                        <div class="dual-phone-stage" id="dualPhoneStage">

                            {{-- ============================================
                                 PHONE 1: STUDENT APP (DEFAULT FRONT)
                                 ============================================ --}}
                            <div class="phone-device phone-student is-front" data-phone="student" role="button"
                                tabindex="-1" aria-label="عرض واجهة تطبيق الطالب">
                                <span class="phone-peek-badge" aria-hidden="true">
                                    <i class="fa-solid fa-arrows-rotate"></i>
                                    <span>تطبيق الطالب</span>
                                </span>

                                <div class="phone-screen">
                                    {{-- Top iOS Status Bar & Dynamic Island --}}
                                    <div class="phone-status-bar">
                                        <span class="phone-time">9:41</span>
                                        <span class="phone-dynamic-island" aria-hidden="true"></span>
                                        <span class="phone-status-icons" aria-hidden="true">
                                            <i class="fa-solid fa-signal"></i>
                                            <i class="fa-solid fa-wifi"></i>
                                            <i class="fa-solid fa-battery-full"></i>
                                        </span>
                                    </div>

                                    {{-- Student Home Screen UI (RTL) --}}
                                    <div class="app-ui-body">
                                        {{-- 1. Header --}}
                                        <div class="app-top-header">
                                            <div class="app-header-user">
                                                <span class="app-menu-btn"><i class="fa-solid fa-bars"></i></span>
                                                <span class="app-user-avatar">
                                                    <img src="{{ asset('images/mockup-student-1.jpg') }}" alt="كريم">
                                                </span>
                                                <div class="app-user-greeting">
                                                    <span class="app-greeting-sub">مرحباً بك،</span>
                                                    <span class="app-greeting-name">كريم</span>
                                                </div>
                                            </div>
                                            <span class="app-bell-btn">
                                                <i class="fa-regular fa-bell"></i>
                                                <span class="app-bell-dot"></span>
                                            </span>
                                        </div>

                                        {{-- 2. Stat Cards --}}
                                        <div class="app-stats-row">
                                            <div class="app-stat-pill">
                                                <span class="app-stat-ico"><i class="fa-solid fa-clock"></i></span>
                                                <div class="app-stat-meta">
                                                    <span class="app-stat-label">ساعات التعلم</span>
                                                    <span class="app-stat-val">232 دقيقة</span>
                                                </div>
                                            </div>
                                            <div class="app-stat-pill is-gold">
                                                <span class="app-stat-ico"><i class="fa-solid fa-hourglass-half"></i></span>
                                                <div class="app-stat-meta">
                                                    <span class="app-stat-label">الرصيد المتبقي</span>
                                                    <span class="app-stat-val">348 دقيقة</span>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- 3. Wartil Brand Promo Banner --}}
                                        <div class="app-brand-banner">
                                            <div class="app-brand-copy">
                                                <span class="app-brand-url">www.wartil.com</span>
                                                <span class="app-brand-title">تطبيق ورتل</span>
                                                <span class="app-brand-sub">رفيقك في طريق القرآن</span>
                                            </div>
                                            <div class="app-brand-logo-box">
                                                <img src="{{ asset('images/mainlogo.png') }}" alt="ورتل">
                                            </div>
                                        </div>
                                        <div class="app-promo-dots" aria-hidden="true">
                                            <span></span>
                                            <span class="is-active"></span>
                                            <span></span>
                                        </div>

                                        {{-- 4. Learning Tracks --}}
                                        <div>
                                            <div class="app-section-head">
                                                <span class="app-section-title">المسارات التعليمية</span>
                                                <span class="app-section-more">عرض الكل</span>
                                            </div>
                                            <div class="app-tracks-grid">
                                                <div class="app-track-tile tile-mint">
                                                    <span class="app-track-ico"><i class="fa-solid fa-book-quran"></i></span>
                                                    <span class="app-track-name">مسار الحفظ والتلقين</span>
                                                </div>
                                                <div class="app-track-tile tile-teal">
                                                    <span class="app-track-ico"><i class="fa-solid fa-microphone-lines"></i></span>
                                                    <span class="app-track-name">مسار تصحيح التلاوة</span>
                                                </div>
                                                <div class="app-track-tile tile-lavender">
                                                    <span class="app-track-ico"><i class="fa-solid fa-award"></i></span>
                                                    <span class="app-track-name">مسار الإجازة بالسند</span>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- 5. Featured Teachers --}}
                                        <div>
                                            <div class="app-section-head">
                                                <span class="app-section-title">المعلمون المتميزون</span>
                                                <span class="app-section-more">عرض الكل</span>
                                            </div>
                                            <div class="app-teachers-grid">
                                                <div class="app-teacher-card">
                                                    <span class="app-teacher-ava">
                                                        <img src="{{ asset('images/mockup-sheikh-1.jpg') }}"
                                                            alt="الشيخ محمود عبد الله">
                                                        <span class="app-teacher-online"></span>
                                                    </span>
                                                    <span class="app-teacher-name">الشيخ محمود عبد الله</span>
                                                    <span class="app-teacher-rate"><i class="fa-solid fa-star"></i> 5.0</span>
                                                    <span class="app-book-btn">حجز الآن</span>
                                                </div>

                                                <div class="app-teacher-card">
                                                    <span class="app-teacher-ava">
                                                        <img src="{{ asset('images/mockup-sheikh-2.jpg') }}"
                                                            alt="الشيخ طارق السيد">
                                                        <span class="app-teacher-online"></span>
                                                    </span>
                                                    <span class="app-teacher-name">الشيخ طارق السيد</span>
                                                    <span class="app-teacher-rate"><i class="fa-solid fa-star"></i> 4.9</span>
                                                    <span class="app-book-btn">حجز الآن</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 6. Student Bottom Nav (6 Icons) --}}
                                    <div class="app-bottom-nav nav-cols-6">
                                        <div class="app-nav-item is-active">
                                            <i class="fa-solid fa-house"></i>
                                            <span>الرئيسية</span>
                                        </div>
                                        <div class="app-nav-item">
                                            <i class="fa-solid fa-chalkboard-user"></i>
                                            <span>المعلمون</span>
                                        </div>
                                        <div class="app-nav-item">
                                            <i class="fa-regular fa-calendar-check"></i>
                                            <span>الحجوزات</span>
                                        </div>
                                        <div class="app-nav-item">
                                            <i class="fa-solid fa-book-quran"></i>
                                            <span>المقرأة</span>
                                        </div>
                                        <div class="app-nav-item">
                                            <i class="fa-solid fa-video"></i>
                                            <span>جلساتي</span>
                                        </div>
                                        <div class="app-nav-item">
                                            <i class="fa-solid fa-users"></i>
                                            <span>التابعين</span>
                                        </div>
                                    </div>
                                    <div class="phone-home-indicator-wrap" aria-hidden="true">
                                        <span class="phone-home-indicator"></span>
                                    </div>
                                </div>
                            </div>

                            {{-- ============================================
                                 PHONE 2: TEACHER APP (PEEKING BEHIND)
                                 ============================================ --}}
                            <div class="phone-device phone-teacher is-back" data-phone="teacher" role="button"
                                tabindex="0" aria-label="عرض واجهة تطبيق المعلم">
                                <span class="phone-peek-badge" aria-hidden="true">
                                    <i class="fa-solid fa-arrows-rotate"></i>
                                    <span>تطبيق المعلم</span>
                                </span>

                                <div class="phone-screen">
                                    {{-- Top iOS Status Bar & Dynamic Island --}}
                                    <div class="phone-status-bar">
                                        <span class="phone-time">9:41</span>
                                        <span class="phone-dynamic-island" aria-hidden="true"></span>
                                        <span class="phone-status-icons" aria-hidden="true">
                                            <i class="fa-solid fa-signal"></i>
                                            <i class="fa-solid fa-wifi"></i>
                                            <i class="fa-solid fa-battery-full"></i>
                                        </span>
                                    </div>

                                    {{-- Teacher Home Screen UI (RTL) --}}
                                    <div class="app-ui-body">
                                        {{-- 1. Teacher Header --}}
                                        <div class="app-top-header">
                                            <div class="app-header-user">
                                                <span class="app-menu-btn is-soft"><i class="fa-solid fa-bars"></i></span>
                                                <span class="app-user-avatar">
                                                    <img src="{{ asset('images/mockup-sheikh-1.jpg') }}"
                                                        alt="الشيخ محمود عبد الله">
                                                </span>
                                                <div class="app-user-greeting">
                                                    <span class="app-greeting-sub">أهلاً بك!</span>
                                                    <span class="app-greeting-name">الشيخ محمود عبد الله</span>
                                                </div>
                                            </div>
                                            <span class="app-bell-btn">
                                                <i class="fa-regular fa-bell"></i>
                                                <span class="app-bell-dot"></span>
                                            </span>
                                        </div>

                                        {{-- 2. Dark Emerald Banner + Pagination Dots --}}
                                        <div class="teacher-hero-banner">
                                            <span class="teacher-banner-title">ابدأ رحلتك مع القرآن الآن</span>
                                            <span class="teacher-banner-sub">مع معلمين متخصصين • جلسات مباشرة في أي وقت</span>
                                            <span class="teacher-banner-cta">
                                                <span>ابدأ الآن</span>
                                                <i class="fa-solid fa-arrow-left"></i>
                                            </span>
                                        </div>
                                        <div class="app-promo-dots" aria-hidden="true">
                                            <span class="is-active"></span>
                                            <span></span>
                                            <span></span>
                                        </div>

                                        {{-- 3. Availability & Rating Card --}}
                                        <div class="teacher-status-card">
                                            <div class="teacher-avail-row">
                                                <span class="teacher-avail-label">
                                                    <span class="teacher-avail-dot"></span>
                                                    <span>متاح</span>
                                                </span>
                                                <span class="teacher-toggle-switch" aria-hidden="true"></span>
                                            </div>

                                            <div class="teacher-rating-row-card">
                                                <span class="teacher-rating-label">متوسط تقييماتك</span>
                                                <span class="teacher-rating-score">
                                                    <span class="teacher-rating-stars" aria-hidden="true">
                                                        <i class="fa-solid fa-star"></i>
                                                        <i class="fa-solid fa-star"></i>
                                                        <i class="fa-solid fa-star"></i>
                                                        <i class="fa-solid fa-star"></i>
                                                        <i class="fa-solid fa-star"></i>
                                                    </span>
                                                    <span>4.92</span>
                                                </span>
                                            </div>
                                        </div>

                                        {{-- 4. Recent Calls (4 Diverse Ordinary Students) --}}
                                        <div class="teacher-recent-card">
                                            <div class="app-section-head">
                                                <span class="app-section-title">المكالمات الأخيرة</span>
                                                <span class="app-section-more">عرض الكل</span>
                                            </div>
                                            <div class="recent-students-grid">
                                                <div class="recent-student-item">
                                                    <span class="recent-student-ava">
                                                        <img src="{{ asset('images/mockup-student-1.jpg') }}" alt="كريم أحمد">
                                                    </span>
                                                    <span class="recent-student-name">كريم أحمد</span>
                                                </div>
                                                <div class="recent-student-item">
                                                    <span class="recent-student-ava">
                                                        <img src="{{ asset('images/mockup-student-2.jpg') }}" alt="يوسف حسن">
                                                    </span>
                                                    <span class="recent-student-name">يوسف حسن</span>
                                                </div>
                                                <div class="recent-student-item">
                                                    <span class="recent-student-ava">
                                                        <img src="{{ asset('images/mockup-student-3.jpg') }}" alt="عمر خالد">
                                                    </span>
                                                    <span class="recent-student-name">عمر خالد</span>
                                                </div>
                                                <div class="recent-student-item">
                                                    <span class="recent-student-ava">
                                                        <img src="{{ asset('images/mockup-student-4.jpg') }}" alt="بلال سامي">
                                                    </span>
                                                    <span class="recent-student-name">بلال سامي</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 5. Teacher Bottom Nav (5 Icons) --}}
                                    <div class="app-bottom-nav nav-cols-5">
                                        <div class="app-nav-item is-active">
                                            <i class="fa-solid fa-house"></i>
                                            <span>الرئيسية</span>
                                        </div>
                                        <div class="app-nav-item">
                                            <i class="fa-regular fa-calendar"></i>
                                            <span>جدولي</span>
                                        </div>
                                        <div class="app-nav-item">
                                            <i class="fa-solid fa-video"></i>
                                            <span>جلساتي</span>
                                        </div>
                                        <div class="app-nav-item">
                                            <i class="fa-solid fa-book-quran"></i>
                                            <span>المقرأة</span>
                                        </div>
                                        <div class="app-nav-item">
                                            <i class="fa-solid fa-wallet"></i>
                                            <span>المحفظة</span>
                                        </div>
                                    </div>
                                    <div class="phone-home-indicator-wrap" aria-hidden="true">
                                        <span class="phone-home-indicator"></span>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================
    STATS SECTION
    ========================================= --}}
    <section id="stats" class="stats-section">
        <div class="stats-bg-pattern"></div>
        <div class="container">
            <div class="row g-3 g-md-4">
                <div class="col-lg-3 col-6" data-aos="fade-up" data-aos-delay="80">
                    <div class="stat-item">
                        <div class="stat-icon"><i class="fa-solid fa-user-graduate"></i></div>
                        <div><span class="stat-number" data-target="50000" data-suffix="+">0</span></div>
                        <div class="stat-label">طالب نشط</div>
                    </div>
                </div>

                <div class="col-lg-3 col-6" data-aos="fade-up" data-aos-delay="160">
                    <div class="stat-item">
                        <div class="stat-icon"><i class="fa-solid fa-award"></i></div>
                        <div><span class="stat-number" data-target="1200" data-suffix="+">0</span></div>
                        <div class="stat-label">معلم ومعلمة مجازون</div>
                    </div>
                </div>

                <div class="col-lg-3 col-6" data-aos="fade-up" data-aos-delay="240">
                    <div class="stat-item">
                        <div class="stat-icon"><i class="fa-solid fa-book-quran"></i></div>
                        <div><span class="stat-number" data-target="500000" data-suffix="+">0</span></div>
                        <div class="stat-label">دقيقة تلاوة وحفظ</div>
                    </div>
                </div>

                <div class="col-lg-3 col-6" data-aos="fade-up" data-aos-delay="320">
                    <div class="stat-item">
                        <div class="stat-icon"><i class="fa-solid fa-star"></i></div>
                        <div><span class="stat-number" data-target="4.9" data-decimals="1">0</span></div>
                        <div class="stat-label">تقييم التطبيق</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================
    WHY US SECTION
    ========================================= --}}
    <section id="why-us" class="why-section">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-tag"><i class="fa-solid fa-sparkles"></i> لماذا ورتل؟</span>
                <h2 class="section-title">تجربة تعليمية قرآنية فريدة</h2>
                <p class="section-subtitle">نجمع بين أصالة التلقي بالسند المتصل وأحدث تقنيات التعليم التفاعلي لتحقيق
                    أهدافك</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="why-box">
                        <div class="why-icon"><i class="fa-solid fa-clock"></i></div>
                        <h4 class="fw-bold mb-3">متاح على مدار الساعة</h4>
                        <p class="text-muted mb-0">جلسات مباشرة بالصوت أو الفيديو متاحة لك في أي وقت يناسبك، 24 ساعة
                            يومياً طوال الأسبوع.</p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="180">
                    <div class="why-box">
                        <div class="why-icon"><i class="fa-solid fa-users-rays"></i></div>
                        <h4 class="fw-bold mb-3">مناسب لمختلف الأعمار</h4>
                        <p class="text-muted mb-0">للأطفال والشباب والكبار؛ ستجد معلماً أو معلمة متخصصين ومنهجاً مصمماً
                            لمستواك.</p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-12" data-aos="fade-up" data-aos-delay="260">
                    <div class="why-box">
                        <div class="why-icon"><i class="fa-solid fa-calendar-check"></i></div>
                        <h4 class="fw-bold mb-3">خطط ومسارات مرنة</h4>
                        <p class="text-muted mb-0">اختر خطتك وباقتك ومسارك التعليمي المفضل بلا قيود وبحسب جدولك اليومي.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================
    PROMOTIONS / ADS SECTION
    ========================================= --}}
    @if (isset($ads) && $ads->count() > 0)
        <section id="promotions" class="promotions-section">
            <div class="container">
                <div class="section-header mb-4" data-aos="fade-up">
                    <span class="section-tag"><i class="fa-solid fa-gift"></i> حصرياً لك</span>
                    <h2 class="section-title">أحدث العروض والفعاليات</h2>
                </div>

                <div class="owl-carousel ads-carousel owl-theme" data-aos="fade-up" data-aos-delay="100">
                    @foreach ($ads as $ad)
                            <div class="item">
                                @if ($ad->link)
                                    <a href="{{ $ad->link }}" target="_blank" rel="noopener noreferrer" class="ad-banner-link">
                                @else
                                        <div class="ad-banner-link" style="cursor: default;">
                                    @endif
                                        <div class="ad-banner-wrapper">
                                            @if ($ad->image_url)
                                                <img src="{{ $ad->image_url }}" alt="{{ $ad->title ?? 'عرض ترويجي من ورتل' }}"
                                                    class="ad-banner-img">
                                            @else
                                                <div class="ad-fallback-card" @if ($ad->bg_color)
                                                style="background: {{ $ad->bg_color }};" @endif>
                                                    <h4 class="fw-bold mb-2">{{ $ad->title }}</h4>
                                                    @if ($ad->subtitle)
                                                        <p class="mb-0 opacity-90 small">{{ $ad->subtitle }}</p>
                                                    @endif
                                                </div>
                                            @endif

                                            @if ($ad->link)
                                                <div class="ad-overlay-icon" aria-hidden="true">
                                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                                </div>
                                            @endif
                                        </div>
                                        @if ($ad->link)
                                            </a>
                                        @else
                                    </div>
                                @endif
                        </div>
                    @endforeach
            </div>
            </div>
        </section>
    @endif

    {{-- =========================================
    ELEVATED ABOUT US SECTION (#about)
    ========================================= --}}
    <section id="about" class="about-section">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-tag"><i class="fa-solid fa-mosque"></i> من نحن</span>
                <h2 class="section-title">ورتل.. رفيقك الموثوق في رحلة كتاب الله</h2>
                <p class="section-subtitle">نعرّفك بهويتنا، ما نقدمه لطلاب القرآن حول العالم، والرسالة التي نعمل لأجلها
                    كل يوم</p>
            </div>

            {{-- Row 1: Who We Are + What We Do (4 Pillars) --}}
            <div class="row g-4 align-items-stretch mb-5">
                <div class="col-lg-5" data-aos="fade-up" data-aos-delay="80">
                    <div class="about-intro-card">
                        <div>
                            <span class="section-tag mb-3"><i class="fa-solid fa-circle-info"></i> من نحن؟</span>
                            <h3 class="fw-bold mb-3" style="color: var(--primary-deep); font-size: 1.55rem;">
                                منصة قرآنية تقنية متخصصة تجمع بين السند المتصل والتقنية الحديثة
                            </h3>
                            <p class="about-intro-lead">
                                تطبيق «ورتل» هو منصة تعليمية رقمية رائدة متخصصة في تعليم القرآن الكريم وعلومه، تأسست
                                لتمكين المسلمين في كل مكان من التلاوة الصحيحة والحفظ المتقن بسهولة ويسر.
                            </p>
                            <p class="about-intro-body">
                                نجمع تحت سقف واحد نخبة من المقرئين والمقرئات المجازين بالسند المتصل، مع بنية تقنية
                                تفاعلية عالية الجودة تمنح كل طالب — طفلاً كان أم بالغاً — تجربة تعليمية آمنة ومنظمة
                                ومستمرة.
                            </p>
                        </div>

                        <div class="about-trust-strip">
                            <span class="about-trust-pill"><i class="fa-solid fa-certificate"></i> معلمون مجازون
                                بالسند</span>
                            <span class="about-trust-pill"><i class="fa-solid fa-shield-halved"></i> بيئة آمنة
                                ومراقبة</span>
                            <span class="about-trust-pill"><i class="fa-solid fa-globe"></i> متاح حول العالم</span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7" data-aos="fade-up" data-aos-delay="160">
                    <div class="about-pillars-title">
                        <i class="fa-solid fa-layer-group"></i>
                        <span>ماذا نقدم في ورتل؟</span>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="pillar-card">
                                <div class="pillar-icon"><i class="fa-solid fa-video"></i></div>
                                <h5 class="pillar-title">حلقات فردية 1-on-1 مباشرة</h5>
                                <p class="pillar-desc">جلسات خاصة بالصوت أو الفيديو مع معلمك المختار، تتيح لك التسميع
                                    وتصحيح التلاوة بتركيز كامل وخصوصية تامة.</p>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="pillar-card">
                                <div class="pillar-icon"><i class="fa-solid fa-people-group"></i></div>
                                <h5 class="pillar-title">مقرأة وفصول جماعية تفاعلية</h5>
                                <p class="pillar-desc">مقارئ قرآنية وحلقات جماعية مباشرة بإشراف مشايخ مجازين تعزز الهمة
                                    والتنافس الإيجابي بين الطلاب.</p>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="pillar-card">
                                <div class="pillar-icon"><i class="fa-solid fa-route"></i></div>
                                <h5 class="pillar-title">مسارات من التأسيس حتى الإجازة</h5>
                                <p class="pillar-desc">مناهج متدرجة تشمل تأسيس القراءة العربية، تصحيح التلاوة والتجويد،
                                    الحفظ والمراجعة، ومسار الإجازة بالسند.</p>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="pillar-card">
                                <div class="pillar-icon"><i class="fa-solid fa-chart-line"></i></div>
                                <h5 class="pillar-title">متابعة دقيقة وتقارير تقدم</h5>
                                <p class="pillar-desc">سجل منظم للحصص والدقائق وتقارير متابعة مستمرة تساعد الطالب وولي
                                    الأمر على قياس الإنجاز خطوة بخطوة.</p>
                            </div>
                        </div>
                    </div>

                    @if (isset($tracks) && $tracks->count() > 0)
                        <div class="about-tracks-bar">
                            <span class="fw-bold small" style="color: var(--gold-dark);">
                                <i class="fa-solid fa-book-open ms-1"></i> مساراتنا المعتمدة:
                            </span>
                            @foreach ($tracks->take(6) as $track)
                                <span class="about-track-chip">
                                    <i class="fa-solid fa-check-circle"></i>
                                    <span>{{ $track->name }}</span>
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Row 2: Goal, Mission & Vision (3 Executive Cards) --}}
            <div class="row g-4">
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="mission-card">
                        <div class="mission-icon"><i class="fa-solid fa-bullseye"></i></div>
                        <h5>هدفنا</h5>
                        <p>تمكين كل مسلم، في أي عمر ومكان، من تعلم القرآن الكريم وحفظه بسهولة وإتقان عبر ربطه بأفضل
                            المعلمين المجازين بأعلى جودة تقنية.</p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="180">
                    <div class="mission-card accent-gold">
                        <div class="mission-icon"><i class="fa-solid fa-envelope-open-text"></i></div>
                        <h5>رسالتنا</h5>
                        <p>إيصال نور القرآن الكريم إلى القلوب عبر تعليم تفاعلي متقن ومنهجي يربط الأجيال بكلام الله حفظاً
                            وتلاوةً وتدبراً وعملاً.</p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-12" data-aos="fade-up" data-aos-delay="260">
                    <div class="mission-card accent-medium">
                        <div class="mission-icon"><i class="fa-solid fa-eye"></i></div>
                        <h5>رؤيتنا</h5>
                        <p>أن نكون المنصة القرآنية الرقمية الأولى والأكثر موثوقية عالمياً في تخريج حفظة متقنين ومجازين
                            يحملون رسالة القرآن الكريم.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================
    EXECUTIVE PACKAGES SECTION (#packages)
    ========================================= --}}
    <section id="packages" class="pricing-section">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-tag"><i class="fa-solid fa-layer-group"></i> باقات الدقائق</span>
                <h2 class="section-title">اختر خطتك التعليمية بمرونة</h2>
                <p class="section-subtitle">باقات مصممة لتناسب جدولك وميزانيتك، مع دقائق هدية وصلاحية مرنة وحصص مباشرة
                    عبر التطبيق</p>
            </div>

            @if (isset($packages) && $packages->count() > 0)
                <div class="owl-carousel packages-carousel owl-theme">
                    @foreach ($packages as $package)
                        <div class="item px-2">
                            <div
                                class="pkg-card-exec {{ $package->is_popular ? 'is-popular' : '' }} {{ $package->is_vip ? 'is-vip' : '' }}">

                                {{-- Top Badges Row --}}
                                <div class="pkg-badges-row">
                                    @if ($package->is_vip)
                                        <span class="pkg-pill pkg-pill-vip">
                                            <i class="fa-solid fa-crown"></i> باقة VIP
                                        </span>
                                    @elseif ($package->is_popular)
                                        <span class="pkg-pill pkg-pill-popular">
                                            <i class="fa-solid fa-fire"></i> الأكثر توفيراً
                                        </span>
                                    @else
                                        <span></span>
                                    @endif

                                    @if ($package->has_discount)
                                        <span class="pkg-pill pkg-pill-discount">
                                            <i class="fa-solid fa-tag"></i> خصم {{ round($package->discount) }}%
                                        </span>
                                    @endif
                                </div>

                                {{-- Package Title & Minutes Hero Block --}}
                                <div class="pkg-header">
                                    <h4 class="pkg-title">{{ $package->name }}</h4>

                                    <div class="pkg-minutes-hero">
                                        <div class="mins-value-row">
                                            <span class="mins-num">{{ number_format($package->base_minutes) }}</span>
                                            <span class="mins-unit">دقيقة</span>
                                        </div>

                                        @if ($package->bonus_minutes > 0)
                                            <div class="pkg-bonus-pill">
                                                <i class="fa-solid fa-gift"></i>
                                                <span>+ {{ number_format($package->bonus_minutes) }} دقيقة هدية</span>
                                            </div>
                                        @endif

                                        <span class="pkg-total-summary">
                                            إجمالي {{ number_format($package->total_minutes) }} دقيقة تلاوة
                                        </span>
                                    </div>
                                </div>

                                {{-- Pricing Block --}}
                                <div class="pkg-pricing-block">
                                    @if ($package->has_discount)
                                        <div class="price-old-row">
                                            <span class="price-old">
                                                {{ number_format($package->original_price, 2) }} {{ $package->currency_label }}
                                            </span>
                                            @if ($package->savings_amount > 0)
                                                <span class="price-savings-badge">
                                                    وفّر {{ number_format($package->savings_amount, 2) }} {{ $package->currency_label }}
                                                </span>
                                            @endif
                                        </div>
                                    @endif

                                    <div class="price-current">
                                        <span class="price-amount">{{ number_format($package->final_price, 2) }}</span>
                                        <span class="price-currency">{{ $package->currency_label }}</span>
                                    </div>

                                    @if ($package->total_minutes > 0)
                                        <div class="price-per-unit">
                                            سعر الدقيقة: {{ number_format($package->price_per_minute, 2) }}
                                            {{ $package->currency_label }}
                                            • الجلسة (30 د): {{ number_format($package->price_per_minute * 30, 2) }}
                                            {{ $package->currency_label }}
                                        </div>
                                    @endif
                                </div>

                                {{-- Feature Checklist --}}
                                <div class="pkg-content">
                                    <ul class="pkg-features-list">
                                        <li>
                                            <i class="fa-solid fa-circle-check"></i>
                                            <span>صلاحية {{ $package->validity_days }} يوم من تاريخ الاشتراك</span>
                                        </li>
                                        @if ($package->description)
                                            <li>
                                                <i class="fa-solid fa-circle-check"></i>
                                                <span>{{ $package->description }}</span>
                                            </li>
                                        @endif
                                        <li>
                                            <i class="fa-solid fa-circle-check"></i>
                                            <span>جلسات فردية 1-on-1 مباشرة بالصوت والفيديو</span>
                                        </li>
                                        <li>
                                            <i class="fa-solid fa-circle-check"></i>
                                            <span>حجز مرن على مدار الساعة مع نخبة المجازين</span>
                                        </li>
                                    </ul>
                                </div>

                                {{-- CTA --}}
                                <a href="#download-app" class="pkg-action-btn">
                                    <span>ابدأ عبر التطبيق</span>
                                    <i class="fa-solid fa-arrow-left"></i>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state-box" data-aos="fade-up">
                    <div class="empty-state-icon"><i class="fa-solid fa-box-open"></i></div>
                    <h4 class="fw-bold mb-2">الباقات متاحة مباشرة داخل التطبيق</h4>
                    <p class="text-muted mb-4">حمّل تطبيق ورتل الآن لاستعراض أحدث باقات الدقائق والعروض المخصصة لبلدك.</p>
                    <a href="#download-app" class="btn-nav-cta">
                        <span>حمل التطبيق الآن</span>
                        <i class="fa-solid fa-arrow-up"></i>
                    </a>
                </div>
            @endif
        </div>
    </section>

    {{-- =========================================
    UPGRADED TEACHERS SECTION (#teachers)
    ========================================= --}}
    <section id="teachers" class="teachers-section">
        <div class="container">
            <div class="teachers-header-bar" data-aos="fade-up">
                <div>
                    <span class="section-tag"><i class="fa-solid fa-chalkboard-user"></i> الكادر التعليمي</span>
                    <h2 class="section-title mb-1">نخبة من المعلمين المجازين</h2>
                    <p class="section-subtitle">كوكبة مختارة بعناية من أهل القرآن المجازين بالسند المتصل وخبرة التعليم
                        التفاعلي</p>
                </div>

                <a href="{{ route('teacher.index') }}" class="btn-gold-cta">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>انضم لكادرنا التعليمي</span>
                </a>
            </div>

            @if (isset($teachers) && $teachers->count() > 0)
                <div class="owl-carousel teachers-carousel owl-theme">
                    @foreach ($teachers as $teacher)
                        <div class="item px-2">
                            <div class="teacher-card-pro">
                                <div class="teacher-avatar-wrap">
                                    @if ($teacher->photo_url)
                                        <img src="{{ $teacher->photo_url }}" alt="{{ $teacher->name }}" class="teacher-avatar-img"
                                            onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.classList.remove('d-none');}">
                                        <div class="teacher-initials-avatar d-none" aria-hidden="true">{{ $teacher->initials }}
                                        </div>
                                    @else
                                        <div class="teacher-initials-avatar" aria-hidden="true">{{ $teacher->initials }}</div>
                                    @endif
                                </div>

                                <span class="teacher-verified-badge">
                                    <i class="fa-solid fa-certificate"></i>
                                    <span>مجاز بالسند</span>
                                </span>

                                <h5 class="teacher-name">{{ $teacher->name }}</h5>

                                @if ($teacher->qualification)
                                    <p class="teacher-qualification" title="{{ $teacher->qualification }}">
                                        {{ $teacher->qualification }}
                                    </p>
                                @endif

                                <div class="teacher-tracks-row">
                                    <span class="teacher-track-pill">
                                        <i class="fa-solid fa-book-quran"></i>
                                        <span>{{ $teacher->primary_track }}</span>
                                    </span>
                                    @if ($teacher->extra_tracks_count > 0)
                                        <span class="teacher-track-more">+{{ $teacher->extra_tracks_count }}</span>
                                    @endif
                                </div>

                                <div class="teacher-meta-footer">
                                    <div class="teacher-rating-row">
                                        <span class="teacher-stars"
                                            aria-label="التقييم {{ number_format($teacher->rating, 1) }} من 5">
                                            @for ($i = 1; $i <= 5; $i++)
                                                @if ($teacher->rating >= $i)
                                                    <i class="fa-solid fa-star"></i>
                                                @elseif ($teacher->rating >= ($i - 0.5))
                                                    <i class="fa-solid fa-star-half-stroke"></i>
                                                @else
                                                    <i class="fa-regular fa-star"></i>
                                                @endif
                                            @endfor
                                        </span>
                                        <span>{{ number_format($teacher->rating, 1) }}</span>
                                        @if ($teacher->ratings_count > 0)
                                            <span class="teacher-reviews-count">({{ $teacher->ratings_count }} تقييم)</span>
                                        @endif
                                    </div>

                                    @if ($teacher->experience_years && $teacher->experience_years > 0)
                                        <div class="teacher-exp-pill">
                                            <i class="fa-solid fa-briefcase"></i>
                                            <span>خبرة {{ $teacher->experience_years }}
                                                {{ $teacher->experience_years === 1 ? 'سنة' : 'سنوات' }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state-box" data-aos="fade-up">
                    <div class="empty-state-icon"><i class="fa-solid fa-users"></i></div>
                    <h4 class="fw-bold mb-2">كوكبة من المعلمين المجازين بانتظارك داخل التطبيق</h4>
                    <p class="text-muted mb-0">تصفح ملفات المعلمين والمعلمات واحجز جلستك الأولى مباشرة عبر تطبيق ورتل.</p>
                </div>
            @endif

            {{-- Teacher Recruitment Strip --}}
            <div class="teacher-cta-strip" data-aos="fade-up">
                <div>
                    <h5 class="fw-bold mb-1" style="color: var(--primary-deep);">هل أنت معلم أو معلمة قرآن كريم مجاز
                        بالسند؟</h5>
                    <p class="text-muted mb-0 small">انضم إلى أسرة ورتل وساهم في تعليم كتاب الله لآلاف الطلاب حول العالم
                        بمرونة كاملة.</p>
                </div>
                <a href="{{ route('teacher.index') }}" class="btn-gold-cta">
                    <span>قدّم للانضمام الآن</span>
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
            </div>
        </div>
    </section>

    {{-- =========================================
    UPGRADED TESTIMONIALS SECTION (#testimonials)
    ========================================= --}}
    <section id="testimonials" class="testimonials-section">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-tag"><i class="fa-solid fa-heart"></i> قصص نجاح</span>
                <h2 class="section-title">ماذا يقول طلابنا وأولياء الأمور؟</h2>
                <p class="section-subtitle">شهادات حقيقية تعكس أثر رحلة التعلم المستمرة في تطبيق ورتل</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="testimonial-card accent-gold">
                        <i class="fa-solid fa-quote-left quote-icon" aria-hidden="true"></i>
                        <div class="testimonial-top">
                            <div class="testimonial-initials initials-gold" aria-hidden="true">أ ع</div>
                            <div>
                                <h5 class="fw-bold mb-0" style="color: var(--primary-deep);">أحمد علي</h5>
                                <span class="testimonial-role-pill">
                                    <i class="fa-solid fa-award"></i> ختم القرآن في سنة
                                </span>
                            </div>
                        </div>
                        <div class="stars" aria-label="تقييم 5 من 5">
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                        </div>
                        <p class="testimonial-text">
                            "تجربة رائعة بكل المقاييس. سهولة في التواصل مع المشايخ، ومرونة في المواعيد ساعدتني كثيراً في
                            الاستمرار بالحفظ والمراجعة رغم انشغالي بالعمل اليومي."
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="180">
                    <div class="testimonial-card">
                        <i class="fa-solid fa-quote-left quote-icon" aria-hidden="true"></i>
                        <div class="testimonial-top">
                            <div class="testimonial-initials initials-emerald" aria-hidden="true">س م</div>
                            <div>
                                <h5 class="fw-bold mb-0" style="color: var(--primary-deep);">سارة محمد</h5>
                                <span class="testimonial-role-pill">
                                    <i class="fa-solid fa-children"></i> أم لطالبين
                                </span>
                            </div>
                        </div>
                        <div class="stars" aria-label="تقييم 5 من 5">
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                        </div>
                        <p class="testimonial-text">
                            "تطبيق ممتاز للأطفال! واجهة محببة ومعلمون متخصصون في التعامل التربوي. لاحظت تحسناً كبيراً في
                            مخارج الحروف وحباً متزايداً للقرآن لدى أبنائي."
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-12" data-aos="fade-up" data-aos-delay="260">
                    <div class="testimonial-card accent-medium">
                        <i class="fa-solid fa-quote-left quote-icon" aria-hidden="true"></i>
                        <div class="testimonial-top">
                            <div class="testimonial-initials initials-teal" aria-hidden="true">ع خ</div>
                            <div>
                                <h5 class="fw-bold mb-0" style="color: var(--primary-deep);">عمر خالد</h5>
                                <span class="testimonial-role-pill">
                                    <i class="fa-solid fa-earth-americas"></i> مغترب • مسار القراءات
                                </span>
                            </div>
                        </div>
                        <div class="stars" aria-label="تقييم 4.5 من 5">
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star-half-stroke"></i>
                        </div>
                        <p class="testimonial-text">
                            "كنت أبحث عن شيخ متقن للقراءات وأنا في الخارج، ووجدته في ورتل. جودة الصوت والصورة ممتازة
                            وكأنني أجلس في حلقة حقيقية."
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================
    CONTACT SECTION (#contact)
    ========================================= --}}
    <section id="contact" class="contact-section">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-5" data-aos="fade-up">
                    <span class="section-tag"><i class="fa-solid fa-headset"></i> تواصل معنا</span>
                    <h2 class="section-title mb-3">نحن هنا لمساعدتك دائماً</h2>
                    <p class="text-muted mb-4" style="line-height: 1.85;">
                        فريق دعم «ورتل» متاح على مدار الساعة للإجابة على استفساراتكم ومقترحاتكم حول الباقات أو التسجيل.
                        لا تتردد في مراسلتنا.
                    </p>

                    <div class="contact-info-box">
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fa-solid fa-envelope"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1" style="color: var(--primary-deep);">البريد الإلكتروني</h6>
                                <a href="mailto:{{ $contactInfo->email }}" class="contact-link">
                                    {{ $contactInfo->email }}
                                </a>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fa-brands fa-whatsapp"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1" style="color: var(--primary-deep);">خدمة العملاء (واتساب)</h6>
                                <a href="{{ $contactInfo->whatsapp_url }}" target="_blank" rel="noopener noreferrer"
                                    class="contact-link" dir="ltr">
                                    {{ $contactInfo->phone_display }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7" data-aos="fade-up" data-aos-delay="120">
                    <div class="contact-form">
                        <h4 class="fw-bold mb-4" style="color: var(--primary-deep);">أرسل لنا رسالة</h4>

                        <form id="contactForm" novalidate>
                            @csrf

                            <div id="formMessage" class="alert d-none mb-3 rounded-3" role="alert"></div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="contactName" class="form-label">الاسم الكامل</label>
                                    <input type="text" id="contactName" name="name" class="form-control"
                                        placeholder="أدخل اسمك الكامل" required maxlength="255">
                                    <div class="invalid-feedback">يرجى إدخال الاسم الكامل.</div>
                                </div>

                                <div class="col-md-6">
                                    <label for="contactEmail" class="form-label">البريد الإلكتروني</label>
                                    <input type="email" id="contactEmail" name="email" class="form-control"
                                        placeholder="example@email.com" required maxlength="255">
                                    <div class="invalid-feedback">يرجى إدخال بريد إلكتروني صحيح.</div>
                                </div>

                                <div class="col-12">
                                    <label for="contactSubject" class="form-label">موضوع الرسالة</label>
                                    <input type="text" id="contactSubject" name="subject" class="form-control"
                                        placeholder="موضوع الاستفسار أو المقترح" required maxlength="255">
                                    <div class="invalid-feedback">يرجى كتابة موضوع الرسالة.</div>
                                </div>

                                <div class="col-12">
                                    <label for="contactMessage" class="form-label">نص الرسالة</label>
                                    <textarea id="contactMessage" name="message" class="form-control" rows="5"
                                        placeholder="اكتب رسالتك هنا بالتفصيل..." required></textarea>
                                    <div class="invalid-feedback">يرجى كتابة محتوى الرسالة.</div>
                                </div>

                                <div class="col-12 pt-2">
                                    <button type="submit" class="btn-submit" id="submitBtn">
                                        <span class="btn-text">إرسال الرسالة</span>
                                        <i class="fa-solid fa-paper-plane"></i>
                                        <span class="spinner-border spinner-border-sm d-none" role="status"
                                            aria-hidden="true"></span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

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
                        <a href="{{ $contactInfo->whatsapp_url }}" target="_blank" rel="noopener noreferrer"
                            aria-label="واتساب ورتل">
                            <i class="fa-brands fa-whatsapp"></i>
                        </a>
                    </div>
                </div>

                <div class="col-lg-2 col-md-6">
                    <h5 class="footer-title">خريطة الموقع</h5>
                    <ul class="footer-links">
                        <li><a href="#top"><i class="fa-solid fa-chevron-left"></i> الرئيسية</a></li>
                        <li><a href="#about"><i class="fa-solid fa-chevron-left"></i> من نحن</a></li>
                        <li><a href="#packages"><i class="fa-solid fa-chevron-left"></i> الباقات</a></li>
                        <li><a href="#teachers"><i class="fa-solid fa-chevron-left"></i> المعلمون</a></li>
                        <li><a href="{{ route('teacher.index') }}"><i class="fa-solid fa-chevron-left"></i> انضم
                                كمعلم</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h5 class="footer-title">الدعم والسياسات</h5>
                    <ul class="footer-links">
                        <li><a href="{{ route('policies') }}"><i class="fa-solid fa-chevron-left"></i> سياسة
                                الخصوصية</a></li>
                        <li><a href="#testimonials"><i class="fa-solid fa-chevron-left"></i> آراء طلابنا</a></li>
                        <li><a href="#contact"><i class="fa-solid fa-chevron-left"></i> تواصل معنا</a></li>
                        <li>
                            <a href="{{ $contactInfo->whatsapp_url }}" target="_blank" rel="noopener noreferrer">
                                <i class="fa-solid fa-chevron-left"></i>
                                <span dir="ltr">{{ $contactInfo->phone_display }}</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h5 class="footer-title">اشترك في النشرة</h5>
                    <p class="small mb-3" style="color: #c4d6d1;">احصل على أحدث المقالات والنصائح القرآنية وعروض
                        الباقات.</p>
                    <form id="newsletterForm" class="newsletter-form" novalidate>
                        <input type="email" id="newsletterEmail" placeholder="أدخل بريدك الإلكتروني"
                            aria-label="البريد الإلكتروني للنشرة البريدية" required>
                        <button type="submit" aria-label="اشتراك في النشرة">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </form>
                    <div id="newsletterFeedback" class="newsletter-feedback" aria-live="polite"></div>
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

    {{-- =========================================
    SCRIPTS
    ========================================= --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>

    <script>
        $(document).ready(function () {
            // 1. AOS Animations
            if (typeof AOS !== 'undefined') {
                AOS.init({
                    once: true,
                    offset: 40,
                    duration: 700
                });
            }

            // 2. Navbar Scroll Elevation & Active Link Highlight
            const $navbar = $('#mainNavbar');
            const $navLinks = $('.navbar-nav .nav-link');

            function updateNavbarState() {
                if ($(window).scrollTop() > 24) {
                    $navbar.addClass('scrolled');
                } else {
                    $navbar.removeClass('scrolled');
                }

                const scrollPos = $(window).scrollTop() + 140;
                $navLinks.each(function () {
                    const href = $(this).attr('href');
                    if (!href || !href.startsWith('#')) return;
                    const $target = $(href);
                    if ($target.length) {
                        const top = $target.offset().top;
                        const bottom = top + $target.outerHeight();
                        if (scrollPos >= top && scrollPos < bottom) {
                            $navLinks.removeClass('active');
                            $(this).addClass('active');
                        }
                    }
                });
            }

            $(window).on('scroll', updateNavbarState);
            updateNavbarState();

            // 3. Owl Carousels
            if ($('.ads-carousel').length) {
                $('.ads-carousel').owlCarousel({
                    rtl: true,
                    loop: false,
                    margin: 18,
                    nav: false,
                    dots: true,
                    autoplay: true,
                    autoplayTimeout: 4500,
                    autoplayHoverPause: true,
                    smartSpeed: 700,
                    responsive: {
                        0: { items: 1 },
                        768: { items: 2 },
                        992: { items: 3 }
                    }
                });
            }

            if ($('.packages-carousel').length) {
                $('.packages-carousel').owlCarousel({
                    rtl: true,
                    loop: false,
                    margin: 12,
                    nav: false,
                    dots: true,
                    autoplay: false,
                    smartSpeed: 700,
                    responsive: {
                        0: { items: 1 },
                        768: { items: 2 },
                        1100: { items: 3 }
                    }
                });
            }

            if ($('.teachers-carousel').length) {
                $('.teachers-carousel').owlCarousel({
                    rtl: true,
                    loop: false,
                    margin: 12,
                    nav: false,
                    dots: true,
                    autoplay: true,
                    autoplayTimeout: 4000,
                    autoplayHoverPause: true,
                    smartSpeed: 700,
                    responsive: {
                        0: { items: 1 },
                        576: { items: 2 },
                        992: { items: 3 },
                        1200: { items: 4 }
                    }
                });
            }

            // 4. Precision Counter Animation (Supports Decimals like 4.9 & Formatted Integers like 50,000+)
            const counters = document.querySelectorAll('.stat-number');

            function formatCounterValue(value, decimals, suffix) {
                if (decimals > 0) {
                    return value.toFixed(decimals) + suffix;
                }
                return Math.round(value).toLocaleString('en-US') + suffix;
            }

            function animateCounter(counter) {
                const target = parseFloat(counter.getAttribute('data-target') || '0');
                const decimals = parseInt(counter.getAttribute('data-decimals') || (Number.isInteger(target) ? '0' : '1'), 10);
                const suffix = counter.getAttribute('data-suffix') || '';
                const duration = 1400;
                const startTime = performance.now();

                function tick(now) {
                    const progress = Math.min((now - startTime) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    const current = target * eased;

                    if (progress < 1) {
                        counter.textContent = formatCounterValue(current, decimals, '');
                        requestAnimationFrame(tick);
                    } else {
                        counter.textContent = formatCounterValue(target, decimals, suffix);
                    }
                }

                requestAnimationFrame(tick);
            }

            if ('IntersectionObserver' in window) {
                const counterObserver = new IntersectionObserver((entries, obs) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            animateCounter(entry.target);
                            obs.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.35 });

                counters.forEach(counter => counterObserver.observe(counter));
            } else {
                counters.forEach(counter => animateCounter(counter));
            }

            // 5. Mobile Navbar Collapse & Scroll Lock
            const $navbarCollapse = $('.navbar-collapse');
            const $body = $('body');

            $navbarCollapse.on('show.bs.collapse', function () {
                $body.addClass('nav-locked');
            });

            $navbarCollapse.on('hide.bs.collapse', function () {
                $body.removeClass('nav-locked');
            });

            $('.navbar-nav .nav-link, .nav-link-teacher, .btn-nav-cta').on('click', function () {
                if ($('.navbar-toggler').is(':visible') && $navbarCollapse.hasClass('show')) {
                    $navbarCollapse.collapse('hide');
                }
            });

            $(document).on('click', function (event) {
                const clickOver = $(event.target);
                if ($navbarCollapse.hasClass('show') && !clickOver.closest('.navbar').length) {
                    $navbarCollapse.collapse('hide');
                }
            });

            // 6. Footer Newsletter Feedback (No Broken Reload)
            const newsletterForm = document.getElementById('newsletterForm');
            if (newsletterForm) {
                newsletterForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const emailInput = document.getElementById('newsletterEmail');
                    const feedback = document.getElementById('newsletterFeedback');
                    const email = (emailInput.value || '').trim();
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

                    if (!emailRegex.test(email)) {
                        feedback.style.color = '#fca5a5';
                        feedback.textContent = 'يرجى إدخال بريد إلكتروني صحيح للاشتراك.';
                        emailInput.focus();
                        return;
                    }

                    feedback.style.color = '#86efac';
                    feedback.textContent = 'شكراً لاشتراكك! تم تسجيل بريدك الإلكتروني بنجاح.';
                    newsletterForm.reset();
                });
            }
        });

        // 7. Contact Form AJAX with Arabic Client-Side Validation
        (function () {
            const contactForm = document.getElementById('contactForm');
            if (!contactForm) return;

            const fields = {
                name: contactForm.querySelector('input[name="name"]'),
                email: contactForm.querySelector('input[name="email"]'),
                subject: contactForm.querySelector('input[name="subject"]'),
                message: contactForm.querySelector('textarea[name="message"]')
            };

            Object.values(fields).forEach(field => {
                if (!field) return;
                field.addEventListener('input', () => {
                    field.classList.remove('is-invalid');
                });
            });

            function validateContactFields() {
                let valid = true;
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

                Object.values(fields).forEach(field => field && field.classList.remove('is-invalid'));

                if (!fields.name.value.trim()) {
                    fields.name.classList.add('is-invalid');
                    valid = false;
                }
                if (!emailRegex.test(fields.email.value.trim())) {
                    fields.email.classList.add('is-invalid');
                    valid = false;
                }
                if (!fields.subject.value.trim()) {
                    fields.subject.classList.add('is-invalid');
                    valid = false;
                }
                if (!fields.message.value.trim()) {
                    fields.message.classList.add('is-invalid');
                    valid = false;
                }

                return valid;
            }

            contactForm.addEventListener('submit', function (e) {
                e.preventDefault();

                const btn = document.getElementById('submitBtn');
                const msgBox = document.getElementById('formMessage');
                const spinner = btn.querySelector('.spinner-border');

                msgBox.classList.add('d-none');
                msgBox.classList.remove('alert-success', 'alert-danger');

                if (!validateContactFields()) {
                    msgBox.classList.remove('d-none');
                    msgBox.classList.add('alert-danger');
                    msgBox.textContent = 'يرجى استكمال جميع الحقول المطلوبة بشكل صحيح.';
                    return;
                }

                btn.disabled = true;
                if (spinner) spinner.classList.remove('d-none');

                const formData = new FormData(contactForm);
                const csrfToken = contactForm.querySelector('input[name="_token"]')?.value || '';

                fetch("{{ route('contact.send') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                    .then(response => response.json().then(data => ({ ok: response.ok, data })))
                    .then(({ ok, data }) => {
                        btn.disabled = false;
                        if (spinner) spinner.classList.add('d-none');
                        msgBox.classList.remove('d-none', 'alert-success', 'alert-danger');

                        if (ok && data.status === 'success') {
                            msgBox.classList.add('alert-success');
                            msgBox.textContent = data.message;
                            contactForm.reset();
                            Object.values(fields).forEach(field => field && field.classList.remove('is-invalid'));
                        } else if (data.errors) {
                            Object.entries(data.errors).forEach(([key, messages]) => {
                                if (fields[key]) {
                                    fields[key].classList.add('is-invalid');
                                    const feedback = fields[key].nextElementSibling;
                                    if (feedback && feedback.classList.contains('invalid-feedback') && messages[0]) {
                                        feedback.textContent = messages[0];
                                    }
                                }
                            });
                            msgBox.classList.add('alert-danger');
                            msgBox.textContent = Object.values(data.errors)[0][0] || 'يرجى مراجعة البيانات المدخلة.';
                        } else {
                            msgBox.classList.add('alert-danger');
                            msgBox.textContent = data.message || 'حدث خطأ غير متوقع، يرجى المحاولة لاحقاً.';
                        }
                    })
                    .catch(() => {
                        btn.disabled = false;
                        if (spinner) spinner.classList.add('d-none');
                        msgBox.classList.remove('d-none', 'alert-success');
                        msgBox.classList.add('alert-danger');
                        msgBox.textContent = 'تعذر الاتصال بالخادم، يرجى المحاولة مرة أخرى.';
                    });
            });
        })();

        // 8. Interactive 3D Dual-Smartphone Showcase Swap Logic
        (function () {
            const switcher = document.getElementById('phoneModeSwitcher');
            const stage = document.getElementById('dualPhoneStage');
            if (!switcher || !stage) return;

            const switchButtons = switcher.querySelectorAll('.phone-switch-btn');
            const studentPhone = stage.querySelector('.phone-student');
            const teacherPhone = stage.querySelector('.phone-teacher');
            if (!studentPhone || !teacherPhone) return;

            function setActivePhone(target) {
                const isTeacher = target === 'teacher';
                switcher.setAttribute('data-active', isTeacher ? 'teacher' : 'student');

                switchButtons.forEach(btn => {
                    const active = btn.getAttribute('data-target') === (isTeacher ? 'teacher' : 'student');
                    btn.classList.toggle('is-active', active);
                    btn.setAttribute('aria-selected', active ? 'true' : 'false');
                });

                studentPhone.classList.toggle('is-front', !isTeacher);
                studentPhone.classList.toggle('is-back', isTeacher);
                studentPhone.setAttribute('tabindex', isTeacher ? '0' : '-1');

                teacherPhone.classList.toggle('is-front', isTeacher);
                teacherPhone.classList.toggle('is-back', !isTeacher);
                teacherPhone.setAttribute('tabindex', isTeacher ? '-1' : '0');
            }

            switchButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    setActivePhone(btn.getAttribute('data-target'));
                });
            });

            [studentPhone, teacherPhone].forEach(phone => {
                const mode = phone.getAttribute('data-phone');
                phone.addEventListener('click', () => {
                    if (phone.classList.contains('is-back')) {
                        setActivePhone(mode);
                    }
                });
                phone.addEventListener('keydown', e => {
                    if ((e.key === 'Enter' || e.key === ' ') && phone.classList.contains('is-back')) {
                        e.preventDefault();
                        setActivePhone(mode);
                    }
                });
            });
        })();
    </script>
</body>

</html>