<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>لوحة التحكم - ورتل</title>
    <link rel="icon" href="{{ asset('images/mainlogo.png') }}" type="image/png">

    {{-- Bootstrap & Fonts --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">

    {{-- Custom Styles --}}
    {{-- <link rel="stylesheet" href="{{ asset('dashboard/css/loader.css') }}"> --}}
    {{-- <link rel="stylesheet" href="{{ asset('dashboard/css/sidebar.css') }}"> --}}

    <style>
        :root {
            /* --- Brand Colors --- */
            --primary-dark: #2d8a74;
            --primary-light: #e8f5e9;
            --gold-main: #c49a46;
            --gold-light: #fff8e1;
            --bg-body: #f3f4f6;
            --text-main: #2d3436;

            /* --- Layout Dimensions --- */
            --sidebar-width: 280px;
            --navbar-height: 70px;
        }

        body {
            font-family: 'Cairo', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            overflow-x: hidden;
        }



        /* =========================================
           1. LAYOUT STRUCTURE
           ========================================= */
        #wrapper {
            display: flex;
            width: 100%;
            overflow-x: hidden;
        }

        /* Sidebar Container */
        #sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0;
            right: 0;
            background: #ffffff;
            z-index: 1000;
            transition: all 0.3s ease-in-out;
            border-left: 1px solid #f0f0f0;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.02);
        }

        /* Main Content Wrapper */
        #content-wrapper {
            width: 100%;
            margin-right: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease-in-out;
        }

        /* =========================================
           2. SIDEBAR STYLING (FIXED COLORS)
           ========================================= */
        .sidebar-header {
            height: 80px;
            display: flex;
            align-items: center;
            padding: 0 25px;
            border-bottom: 1px solid #f8f9fa;
        }

        .sidebar-brand {
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--primary-dark);
            margin-right: 10px;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 15px;
            margin: 0;
            flex-grow: 1;
        }

        .sidebar-menu li {
            margin-bottom: 5px;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: #636e72;
            /* Neutral text color */
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .sidebar-link i {
            width: 25px;
            font-size: 1.1rem;
            margin-left: 10px;
            text-align: center;
            color: #b2bec3;
            /* Neutral Icon color */
            transition: 0.3s;
        }

        /* Hover State */
        .sidebar-link:hover {
            background-color: #f0fdf4;
            /* Very light green */
            color: var(--primary-dark);
            transform: translateX(-3px);
        }

        .sidebar-link:hover i {
            color: var(--gold-main);
        }

        /* Active State */
        .sidebar-link.active {
            background: var(--primary-dark);
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(45, 138, 116, 0.3);
        }

        .sidebar-link.active i {
            color: #ffffff;
        }

        /* Collapsible Teachers Dropdown Menu */
        .sidebar-dropdown-toggle {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            padding: 12px 15px;
            color: #636e72;
            background: transparent;
            border: none;
            font-weight: 700;
            font-size: 0.95rem;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.25s ease;
            text-align: right;
        }

        .sidebar-dropdown-toggle .toggle-label {
            display: inline-flex;
            align-items: center;
        }

        .sidebar-dropdown-toggle .toggle-label i {
            width: 25px;
            font-size: 1.1rem;
            margin-left: 10px;
            text-align: center;
            color: #b2bec3;
            transition: 0.25s;
        }

        .sidebar-dropdown-toggle .dropdown-chevron {
            font-size: 0.72rem;
            color: #94a3b8;
            transition: transform 0.25s ease, color 0.25s ease;
            width: auto;
            margin: 0;
        }

        .sidebar-dropdown-toggle[aria-expanded="true"] .dropdown-chevron {
            transform: rotate(-90deg);
            color: var(--primary-dark);
        }

        .sidebar-dropdown-toggle:hover {
            background-color: #f0fdf4;
            color: var(--primary-dark);
        }

        .sidebar-dropdown-toggle:hover .toggle-label i {
            color: var(--gold-main);
        }

        .sidebar-dropdown-toggle.active-parent {
            background: #f0fdfa;
            color: var(--primary-dark);
            border: 1px solid #ccfbf1;
        }

        .sidebar-dropdown-toggle.active-parent .toggle-label i {
            color: var(--primary-dark);
        }

        .sidebar-submenu {
            list-style: none;
            padding: 6px 12px 6px 4px;
            margin: 4px 12px 6px 0;
            border-right: 2px solid #e2e8f0;
        }

        .sidebar-submenu li {
            margin-bottom: 3px;
        }

        .sidebar-sublink {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 12px;
            color: #64748b;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.85rem;
            border-radius: 10px;
            transition: all 0.2s ease;
        }

        .sidebar-sublink i {
            width: 20px;
            font-size: 0.88rem;
            margin-left: 8px;
            text-align: center;
            color: #94a3b8;
            transition: 0.2s;
        }

        .sidebar-sublink:hover {
            background-color: #f0fdf4;
            color: var(--primary-dark);
            transform: translateX(-2px);
        }

        .sidebar-sublink:hover i {
            color: var(--gold-main);
        }

        .sidebar-sublink.active {
            background: var(--primary-dark);
            color: #ffffff;
            box-shadow: 0 3px 8px rgba(45, 138, 116, 0.25);
        }

        .sidebar-sublink.active i {
            color: #ffffff;
        }

        /* Logout Link Specifics */
        .sidebar-link.text-danger:hover {
            background-color: #fff5f5;
            color: #dc3545 !important;
        }

        .sidebar-link.text-danger:hover i {
            color: #dc3545;
        }

        /* Scrollbar for sidebar */
        #sidebar::-webkit-scrollbar {
            width: 5px;
        }

        #sidebar::-webkit-scrollbar-thumb {
            background: #eee;
            border-radius: 10px;
        }

        /* =========================================
           3. TOP NAVBAR
           ========================================= */
        .top-navbar {
            height: var(--navbar-height);
            background: white;
            padding: 0 30px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.03);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 900;
        }

        .menu-toggle-btn {
            background: transparent;
            border: none;
            font-size: 1.4rem;
            color: var(--primary-dark);
            cursor: pointer;
            display: none;
            padding: 5px;
        }

        /* =========================================
           4. DROPDOWNS & NOTIFICATIONS
           ========================================= */
        .notification-menu {
            width: 280px;
            padding: 0;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border-radius: 12px;
        }

        .notif-header {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            font-weight: 700;
            font-size: 0.9rem;
            color: var(--primary-dark);
            background: #fcfcfc;
            border-radius: 12px 12px 0 0;
        }

        .notif-item {
            padding: 12px 15px;
            border-bottom: 1px solid #f9f9f9;
            display: flex;
            align-items: start;
            gap: 12px;
            transition: 0.2s;
        }

        .notif-item:hover {
            background: #f8f9fa;
        }

        .notif-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #e8f5e9;
            color: var(--primary-dark);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 0.9rem;
        }

        .notif-content p {
            margin: 0;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .notif-content span {
            font-size: 0.7rem;
            color: #999;
        }

        /* =========================================
           5. RESPONSIVE LOGIC
           ========================================= */
        @media (max-width: 992px) {
            #sidebar {
                right: calc(var(--sidebar-width) * -1);
                box-shadow: -5px 0 15px rgba(0, 0, 0, 0.1);
            }

            #content-wrapper {
                margin-right: 0;
                width: 100%;
            }

            .menu-toggle-btn {
                display: block;
                margin-left: 15px;
            }

            body.sidebar-active #sidebar {
                right: 0;
            }

            body.sidebar-active {
                overflow: hidden;
            }

            /* Overlay */
            #overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                z-index: 950;
                display: none;
                opacity: 0;
                transition: opacity 0.3s;
                backdrop-filter: blur(2px);
            }

            body.sidebar-active #overlay {
                display: block;
                opacity: 1;
            }

            .top-navbar {
                padding: 0 15px;
            }
        }
    </style>

    @yield('styles')
</head>

<body class="loader-locked">

    {{-- 1. LOADER --}}
    {{-- @include('dashboard.layouts.combonents.loader') --}}

    {{-- 2. OVERLAY FOR MOBILE --}}
    <div id="overlay"></div>

    <div id="wrapper">

        @php
            $authDashboardUser = auth()->user();
            $unreadCount = $authDashboardUser ? (int) $authDashboardUser->unreadNotifications()->count() : 0;
            $recentNotifications = $authDashboardUser ? $authDashboardUser->unreadNotifications()->take(5)->get() : collect();
        @endphp

        {{-- 3. SIDEBAR --}}
        <nav id="sidebar">
            <div class="sidebar-header">
                <img width="50" height="50" src="{{ asset('images/mainlogo.png') }}" alt="Logo">
                <span class="sidebar-brand">ورتل - أدمن</span>
            </div>

            <ul class="sidebar-menu">
                @php
                    $permServiceSidebar = app(\App\Services\PermissionService::class);
                    $canPerm = fn (string $m, string $a = 'view'): bool => $authDashboardUser !== null && $permServiceSidebar->can($authDashboardUser, $m, $a);

                    // Group 2: المعلمون
                    $canSeeTeachersGroup = $canPerm('teachers') || $canPerm('teacher_categories') || $canPerm('tracks') || $canPerm('withdrawals');
                    $isTeachersGroupActive = request()->routeIs('admin.teachers.management*', 'teachers.*', 'teacher-categories.*', 'tracks.*', 'admin.withdrawals*');

                    // Group 3: الطلاب
                    $canSeeStudentsGroup = $canPerm('students') || $canPerm('subscriptions');
                    $isStudentsGroupActive = request()->routeIs('admin.students*', 'admin.subscriptions*');

                    // Group 4: الجلسات والمقرأة
                    $canSeeSessionsGroup = $canPerm('calls') || $canPerm('bookings') || $canPerm('maqraa');
                    $isSessionsGroupActive = request()->routeIs('calls.*', 'admin.bookings.*', 'admin.recitations.*');

                    // Group 5: المالية والباقات
                    $canSeeFinanceGroup = $canPerm('packages') || $canPerm('coupons') || $canPerm('settings');
                    $isFinanceGroupActive = request()->routeIs('packages.*', 'coupons.*', 'settings.freeMinutes');

                    // Group 6: المحتوى والتواصل (الإشعارات متاحة دائماً + الإعلانات)
                    $canSeeContentGroup = $authDashboardUser !== null;
                    $isContentGroupActive = request()->routeIs('admin.notifications.*', 'ads.*');

                    // Group 7: الإعدادات والنظام
                    $canSeeSystemGroup = $canPerm('settings') || $canPerm('supervisors') || $canPerm('supervisors', 'view_audit');
                    $isSystemGroupActive = request()->routeIs('countries.*', 'dashboard.app-versions.*', 'admin.supervisors.*', 'admin.audit-logs.*');
                @endphp

                {{-- 1. الرئيسية (أعلى أولوية) --}}
                @canPerm('dashboard', 'view')
                    <li>
                        <a href="{{ route('admin.dashboard') }}"
                            class="sidebar-link {{ Route::currentRouteName() == 'admin.dashboard' ? 'active' : '' }}">
                            <i class="fa-solid fa-gauge"></i> الرئيسية
                        </a>
                    </li>
                @endcanPerm

                {{-- 2. المعلمون --}}
                @if($canSeeTeachersGroup)
                    <li id="sidebarTeachersGroup">
                        <button type="button"
                            class="sidebar-dropdown-toggle {{ $isTeachersGroupActive ? 'active-parent' : '' }}"
                            data-bs-toggle="collapse"
                            data-bs-target="#sidebarTeachersCollapse"
                            aria-expanded="{{ $isTeachersGroupActive ? 'true' : 'false' }}"
                            aria-controls="sidebarTeachersCollapse"
                            id="sidebarTeachersDropdownBtn">
                            <span class="toggle-label">
                                <i class="fa-solid fa-chalkboard-user"></i> المعلمون
                            </span>
                            <i class="fa-solid fa-chevron-left dropdown-chevron"></i>
                        </button>

                        <div class="collapse {{ $isTeachersGroupActive ? 'show' : '' }}" id="sidebarTeachersCollapse">
                            <ul class="sidebar-submenu">
                                @canPerm('teachers', 'view')
                                    <li>
                                        <a href="{{ route('admin.teachers.management') }}"
                                            class="sidebar-sublink {{ request()->routeIs('admin.teachers.management*') ? 'active' : '' }}"
                                            id="sidebarTeachersManagementLink">
                                            <span><i class="fa-solid fa-chart-line"></i> أداء المعلمين</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('teachers.index') }}"
                                            class="sidebar-sublink {{ request()->routeIs('teachers.*') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-user-check"></i> قائمة وطلبات المعلمين</span>
                                        </a>
                                    </li>
                                @endcanPerm
                                @canPerm('teacher_categories', 'view')
                                    <li>
                                        <a href="{{ route('teacher-categories.index') }}"
                                            class="sidebar-sublink {{ request()->routeIs('teacher-categories.*') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-tags"></i> فئات المعلمين</span>
                                        </a>
                                    </li>
                                @endcanPerm
                                @canPerm('tracks', 'view')
                                    <li>
                                        <a href="{{ route('tracks.index') }}"
                                            class="sidebar-sublink {{ request()->routeIs('tracks.*') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-layer-group"></i> المسارات التعليمية</span>
                                        </a>
                                    </li>
                                @endcanPerm
                                @canPerm('withdrawals', 'view')
                                    <li>
                                        <a href="{{ route('admin.withdrawals.index') }}"
                                            class="sidebar-sublink {{ request()->routeIs('admin.withdrawals*') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-money-bill-transfer"></i> السحوبات المالية</span>
                                        </a>
                                    </li>
                                @endcanPerm
                            </ul>
                        </div>
                    </li>
                @endif

                {{-- 3. الطلاب --}}
                @if($canSeeStudentsGroup)
                    <li id="sidebarStudentsGroup">
                        <button type="button"
                            class="sidebar-dropdown-toggle {{ $isStudentsGroupActive ? 'active-parent' : '' }}"
                            data-bs-toggle="collapse"
                            data-bs-target="#sidebarStudentsCollapse"
                            aria-expanded="{{ $isStudentsGroupActive ? 'true' : 'false' }}"
                            aria-controls="sidebarStudentsCollapse"
                            id="sidebarStudentsDropdownBtn">
                            <span class="toggle-label">
                                <i class="fa-solid fa-users"></i> الطلاب
                            </span>
                            <i class="fa-solid fa-chevron-left dropdown-chevron"></i>
                        </button>

                        <div class="collapse {{ $isStudentsGroupActive ? 'show' : '' }}" id="sidebarStudentsCollapse">
                            <ul class="sidebar-submenu">
                                @canPerm('students', 'view')
                                    <li>
                                        <a href="{{ route('admin.students.performance') }}"
                                            class="sidebar-sublink {{ request()->routeIs('admin.students.performance*') ? 'active' : '' }}"
                                            id="sidebarStudentsPerformanceLink">
                                            <span><i class="fa-solid fa-user-graduate"></i> أداء الطلاب</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('admin.students') }}"
                                            class="sidebar-sublink {{ request()->routeIs('admin.students') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-address-book"></i> قائمة الطلاب</span>
                                        </a>
                                    </li>
                                @endcanPerm
                                @canPerm('subscriptions', 'view')
                                    <li>
                                        <a href="{{ route('admin.subscriptions') }}"
                                            class="sidebar-sublink {{ request()->routeIs('admin.subscriptions*') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-id-card"></i> اشتراكات الطلاب</span>
                                        </a>
                                    </li>
                                @endcanPerm
                            </ul>
                        </div>
                    </li>
                @endif

                {{-- 4. الجلسات والمقرأة --}}
                @if($canSeeSessionsGroup)
                    <li id="sidebarSessionsGroup">
                        <button type="button"
                            class="sidebar-dropdown-toggle {{ $isSessionsGroupActive ? 'active-parent' : '' }}"
                            data-bs-toggle="collapse"
                            data-bs-target="#sidebarSessionsCollapse"
                            aria-expanded="{{ $isSessionsGroupActive ? 'true' : 'false' }}"
                            aria-controls="sidebarSessionsCollapse"
                            id="sidebarSessionsDropdownBtn">
                            <span class="toggle-label">
                                <i class="fa-solid fa-headset"></i> الجلسات والمقرأة
                            </span>
                            <i class="fa-solid fa-chevron-left dropdown-chevron"></i>
                        </button>

                        <div class="collapse {{ $isSessionsGroupActive ? 'show' : '' }}" id="sidebarSessionsCollapse">
                            <ul class="sidebar-submenu">
                                @canPerm('calls', 'view')
                                    <li>
                                        <a href="{{ route('calls.index') }}"
                                            class="sidebar-sublink {{ request()->routeIs('calls.*') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-phone"></i> المكالمات الخاصة</span>
                                        </a>
                                    </li>
                                @endcanPerm
                                @canPerm('bookings', 'view')
                                    <li>
                                        <a href="{{ route('admin.bookings.index') }}"
                                            class="sidebar-sublink {{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-calendar-check"></i> الحجوزات والمواعيد</span>
                                        </a>
                                    </li>
                                @endcanPerm
                                @canPerm('maqraa', 'view')
                                    <li>
                                        <a href="{{ route('admin.recitations.create') }}"
                                            class="sidebar-sublink {{ request()->routeIs('admin.recitations.*') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-video"></i> جلسات المقرأة</span>
                                        </a>
                                    </li>
                                @endcanPerm
                            </ul>
                        </div>
                    </li>
                @endif

                {{-- 5. المالية والباقات --}}
                @if($canSeeFinanceGroup)
                    <li id="sidebarFinanceGroup">
                        <button type="button"
                            class="sidebar-dropdown-toggle {{ $isFinanceGroupActive ? 'active-parent' : '' }}"
                            data-bs-toggle="collapse"
                            data-bs-target="#sidebarFinanceCollapse"
                            aria-expanded="{{ $isFinanceGroupActive ? 'true' : 'false' }}"
                            aria-controls="sidebarFinanceCollapse"
                            id="sidebarFinanceDropdownBtn">
                            <span class="toggle-label">
                                <i class="fa-solid fa-sack-dollar"></i> المالية والباقات
                            </span>
                            <i class="fa-solid fa-chevron-left dropdown-chevron"></i>
                        </button>

                        <div class="collapse {{ $isFinanceGroupActive ? 'show' : '' }}" id="sidebarFinanceCollapse">
                            <ul class="sidebar-submenu">
                                @canPerm('packages', 'view')
                                    <li>
                                        <a href="{{ route('packages.index') }}"
                                            class="sidebar-sublink {{ request()->routeIs('packages.*') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-box-open"></i> الباقات</span>
                                        </a>
                                    </li>
                                @endcanPerm
                                @canPerm('coupons', 'view')
                                    <li>
                                        <a href="{{ route('coupons.index') }}"
                                            class="sidebar-sublink {{ request()->routeIs('coupons.*') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-ticket"></i> الكوبونات</span>
                                        </a>
                                    </li>
                                @endcanPerm
                                @canPerm('settings', 'view')
                                    <li>
                                        <a href="{{ route('settings.freeMinutes') }}"
                                            class="sidebar-sublink {{ Route::currentRouteName() == 'settings.freeMinutes' ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-gift"></i> الدقائق المجانية</span>
                                        </a>
                                    </li>
                                @endcanPerm
                            </ul>
                        </div>
                    </li>
                @endif

                {{-- 6. المحتوى والتواصل --}}
                @if($canSeeContentGroup)
                    <li id="sidebarContentGroup">
                        <button type="button"
                            class="sidebar-dropdown-toggle {{ $isContentGroupActive ? 'active-parent' : '' }}"
                            data-bs-toggle="collapse"
                            data-bs-target="#sidebarContentCollapse"
                            aria-expanded="{{ $isContentGroupActive ? 'true' : 'false' }}"
                            aria-controls="sidebarContentCollapse"
                            id="sidebarContentDropdownBtn">
                            <span class="toggle-label">
                                <i class="fa-solid fa-bullhorn"></i> المحتوى والتواصل
                                @if($unreadCount > 0 && ! $isContentGroupActive)
                                    <span class="badge rounded-pill bg-danger text-white me-2" style="font-size: 0.66rem; padding: 0.2em 0.5em;">
                                        {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                                    </span>
                                @endif
                            </span>
                            <i class="fa-solid fa-chevron-left dropdown-chevron"></i>
                        </button>

                        <div class="collapse {{ $isContentGroupActive ? 'show' : '' }}" id="sidebarContentCollapse">
                            <ul class="sidebar-submenu">
                                <li>
                                    <a href="{{ route('admin.notifications.index') }}"
                                        class="sidebar-link justify-content-between {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}"
                                        id="sidebarNotificationsLink"
                                        style="padding: 8px 12px; font-size: 0.85rem; border-radius: 10px;">
                                        <span class="d-flex align-items-center">
                                            <i class="fa-solid fa-bell" style="width: 20px; font-size: 0.88rem; margin-left: 8px;"></i> الإشعارات
                                        </span>
                                        @if($unreadCount > 0)
                                            <span class="badge rounded-pill {{ request()->routeIs('admin.notifications.*') ? 'bg-white text-success' : 'bg-danger text-white' }}" style="font-size: 0.7rem; padding: 0.25em 0.55em;">
                                                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                                            </span>
                                        @endif
                                    </a>
                                </li>
                                @canPerm('ads', 'view')
                                    <li>
                                        <a href="{{ route('ads.index') }}"
                                            class="sidebar-sublink {{ request()->routeIs('ads.*') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-ad"></i> الإعلانات</span>
                                        </a>
                                    </li>
                                @endcanPerm
                            </ul>
                        </div>
                    </li>
                @endif

                {{-- 7. الإعدادات والنظام (أدنى أولوية يومية) --}}
                @if($canSeeSystemGroup)
                    <li id="sidebarSystemGroup">
                        <button type="button"
                            class="sidebar-dropdown-toggle {{ $isSystemGroupActive ? 'active-parent' : '' }}"
                            data-bs-toggle="collapse"
                            data-bs-target="#sidebarSystemCollapse"
                            aria-expanded="{{ $isSystemGroupActive ? 'true' : 'false' }}"
                            aria-controls="sidebarSystemCollapse"
                            id="sidebarSystemDropdownBtn">
                            <span class="toggle-label">
                                <i class="fa-solid fa-sliders"></i> الإعدادات والنظام
                            </span>
                            <i class="fa-solid fa-chevron-left dropdown-chevron"></i>
                        </button>

                        <div class="collapse {{ $isSystemGroupActive ? 'show' : '' }}" id="sidebarSystemCollapse">
                            <ul class="sidebar-submenu">
                                @canPerm('settings', 'view')
                                    <li>
                                        <a href="{{ route('countries.index') }}"
                                            class="sidebar-sublink {{ request()->routeIs('countries.*') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-globe"></i> الدول والعملات</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('dashboard.app-versions.index') }}"
                                            class="sidebar-sublink {{ request()->routeIs('dashboard.app-versions.*') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-mobile-screen-button"></i> إصدارات التطبيقات</span>
                                        </a>
                                    </li>
                                @endcanPerm
                                @canPerm('supervisors', 'view')
                                    <li>
                                        <a href="{{ route('admin.supervisors.index') }}"
                                            class="sidebar-sublink {{ request()->routeIs('admin.supervisors*') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-user-shield"></i> المشرفون</span>
                                        </a>
                                    </li>
                                @endcanPerm
                                @canPerm('supervisors', 'view_audit')
                                    <li>
                                        <a href="{{ route('admin.audit-logs.index') }}"
                                            class="sidebar-sublink {{ request()->routeIs('admin.audit-logs*') ? 'active' : '' }}">
                                            <span><i class="fa-solid fa-clipboard-list"></i> سجل التدقيق</span>
                                        </a>
                                    </li>
                                @endcanPerm
                            </ul>
                        </div>
                    </li>
                @endif

                <li>
                    <a href="{{ route('profile') }}"
                        class="sidebar-link {{ Str::startsWith(Route::currentRouteName(), 'profile') ? 'active' : '' }}">
                        <i class="fa-solid fa-user-gear"></i> الملف الشخصي
                    </a>
                </li>
                {{-- Spacer --}}
                <li style="margin-top: 30px; border-top: 1px solid #eee; padding-top: 10px;">
                    <a href="#" class="sidebar-link text-danger" data-bs-toggle="modal"
                        data-bs-target="#logoutModal">
                        <i class="fa-solid fa-right-from-bracket"></i> تسجيل خروج
                    </a>
                </li>
            </ul>
        </nav>

        {{-- 4. CONTENT AREA --}}
        <div id="content-wrapper">

            {{-- Top Navbar --}}
            <nav class="top-navbar">
                <div class="d-flex align-items-center">
                    <button class="menu-toggle-btn ms-2" aria-label="Toggle Menu">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div class="page-title-container">
                        @yield('title')
                    </div>
                </div>

                {{-- Profile & Notifications --}}
                <div class="d-flex align-items-center gap-3">

                    {{-- Notifications --}}
<div class="dropdown">
    <div class="position-relative p-1" data-bs-toggle="dropdown" aria-expanded="false" style="cursor: pointer;">
        <i class="fa-regular fa-bell fs-5 text-secondary"></i>

        {{-- إظهار العداد فقط إذا كان هناك إشعارات غير مقروءة --}}
        @if($unreadCount > 0)
            <span class="position-absolute top-0 start-0 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem; padding: 0.25em 0.4em;">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </div>

    <ul class="dropdown-menu dropdown-menu-end notification-menu shadow-lg" style="width: 320px; max-height: 450px; overflow-y: auto;">
        <li class="notif-header px-3 py-2 fw-bold border-bottom d-flex justify-content-between align-items-center">
            <span>الإشعارات</span>
            @if($unreadCount > 0)
                <span class="badge bg-primary rounded-pill">{{ $unreadCount }} جديد</span>
            @endif
        </li>

        {{-- عرض أحدث الإشعارات ديناميكياً --}}
        @forelse($recentNotifications as $notification)
            @php
                $data = $notification->data;
                $icon = 'fa-bell';

                // تغيير الأيقونة حسب نوع الإشعار
                if(isset($data['type'])) {
                    if($data['type'] == 'new_student') $icon = 'fa-user-graduate';
                    if($data['type'] == 'new_order') $icon = 'fa-sack-dollar';
                    if($data['type'] == 'new_teacher_application') $icon = 'fa-chalkboard-user';
                    if($data['type'] == 'new_withdrawal') $icon = 'fa-money-bill-transfer';
                }
            @endphp
            <li>
                {{-- توجيه الإشعار لصفحة الإشعارات --}}
                <a class="dropdown-item notif-item d-flex gap-3 align-items-start py-3 border-bottom text-wrap" href="{{ route('admin.notifications.index') }}">
                    <div class="notif-icon text-primary mt-1"><i class="fa-solid {{ $icon }} fs-5"></i></div>
                    <div class="notif-content flex-grow-1">
                        <p class="mb-1 fw-bold text-dark" style="font-size: 0.9rem;">{{ $data['title'] ?? 'إشعار جديد' }}</p>
                        <span class="text-muted d-block" style="font-size: 0.75rem;">
                            <i class="fa-regular fa-clock me-1"></i> {{ $notification->created_at->diffForHumans() }}
                        </span>
                    </div>
                </a>
            </li>
        @empty
            <li>
                <div class="dropdown-item text-center text-muted py-4 small">
                    <i class="fa-regular fa-bell-slash fs-4 mb-2 d-block opacity-50"></i>
                    لا توجد إشعارات جديدة
                </div>
            </li>
        @endforelse

        {{-- زر عرض الكل يوجه للصفحة التي برمجناها --}}
        <li class="position-sticky bottom-0 bg-white">
            <a class="dropdown-item text-center p-3 small text-primary fw-bold" href="{{ route('admin.notifications.index') }}" style="background-color: #f8fafc;">
                عرض كل الإشعارات <i class="fa-solid fa-arrow-left ms-1"></i>
            </a>
        </li>
    </ul>
</div>

                    {{-- Admin Info --}}
                    <div class="d-flex align-items-center">
                        <div class="admin-details text-end d-none d-md-block ms-2">
                            <span
                                class="d-block fw-bold small text-dark">{{ Auth::user()->name ?? 'المدير العام' }}</span>
                            <span class="d-block small text-muted"
                                style="font-size: 0.7rem;">{{ Auth::user()->email ?? 'admin@wartel.com' }}</span>
                        </div>
                        <img src="https://ui-avatars.com/api/?name={{ Auth::user()->name ?? 'Admin' }}&background=2d8a74&color=fff"
                            class="rounded-circle border" width="40" height="40" alt="Admin">
                    </div>
                </div>
            </nav>

            {{-- Main Content --}}
            <main class="content-body">
                @yield('content')
            </main>

        </div>
    </div>

    {{-- LOGOUT MODAL --}}
    <div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center p-4">
                    <div class="mb-3 text-danger fs-1"><i class="fa-solid fa-right-from-bracket"></i></div>
                    <h5 class="fw-bold mb-2">تسجيل الخروج</h5>
                    <p class="text-muted small">هل أنت متأكد من رغبتك في تسجيل الخروج؟</p>
                    <div class="mt-4 d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-light btn-sm px-3"
                            data-bs-dismiss="modal">إلغاء</button>
                        <form action="{{ route('admin.logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-danger btn-sm px-3">تأكيد الخروج</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @yield('modals')

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>

    <script>
        // Loader
        // window.addEventListener('load', () => {
        //     const loader = document.getElementById('loader-screen');
        //     if(loader) {
        //         setTimeout(() => {
        //             loader.classList.add('slide-up-exit');
        //             document.body.classList.remove('loader-locked');
        //         }, 1000);
        //     }
        // });

        // Sidebar Logic
        const toggleBtn = document.querySelector('.menu-toggle-btn');
        const overlay = document.getElementById('overlay');
        const body = document.body;

        if (toggleBtn) {
            toggleBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                body.classList.add('sidebar-active');
            });
        }

        if (overlay) {
            overlay.addEventListener('click', () => {
                body.classList.remove('sidebar-active');
            });
        }

        // Auto-close on mobile link click
        document.querySelectorAll('.sidebar-link, .sidebar-sublink').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 992) body.classList.remove('sidebar-active');
            });
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 992) body.classList.remove('sidebar-active');
        });
    </script>

    @yield('scripts')
</body>
</html>
