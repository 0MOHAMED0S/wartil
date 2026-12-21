@extends('dashboard.layouts.master')

@section('title')
    <div class="d-flex align-items-center gap-2">
        <span class="fw-bold fs-5" style="color: #1a4d2e;">الملف الشخصي وإعدادات الحساب</span>
    </div>
@endsection

@section('styles')
    <style>
        :root {
            --prof-dark: #1a4d2e;
            --prof-teal: #0d9488;
            --prof-emerald: #2d8a74;
            --prof-gold: #d4a753;
            --prof-bg: #f8fafc;
            --prof-border: #e2e8f0;
        }

        .prof-page {
            padding: 20px 22px 48px;
            background: var(--prof-bg);
            min-height: calc(100vh - 70px);
            overflow-x: hidden;
        }

        /* Top Executive Identity Hero Banner */
        .prof-hero {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 100%);
            border-radius: 24px;
            padding: 26px 28px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 16px 36px rgba(26, 77, 46, 0.16);
            margin-bottom: 24px;
        }

        .prof-hero::after {
            content: '';
            position: absolute;
            top: -55px;
            left: -55px;
            width: 210px;
            height: 210px;
            border-radius: 50%;
            background: rgba(212, 167, 83, 0.2);
            pointer-events: none;
        }

        .prof-avatar-circle {
            width: 82px;
            height: 82px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.16);
            border: 3px solid rgba(255, 255, 255, 0.72);
            color: #ffffff;
            font-size: 1.7rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.18);
        }

        .prof-hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 13px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.24);
            color: #ffffff;
            white-space: nowrap;
        }

        .prof-hero-badge.badge-gold {
            background: rgba(212, 167, 83, 0.24);
            border-color: rgba(253, 230, 138, 0.65);
            color: #fef3c7;
        }

        /* Executive Cards */
        .prof-card {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid var(--prof-border);
            padding: 22px 24px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
            margin-bottom: 20px;
        }

        .prof-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            padding-bottom: 14px;
            margin-bottom: 18px;
            border-bottom: 1px solid #f1f5f9;
        }

        .prof-card-title {
            font-size: 1rem;
            font-weight: 800;
            color: #1a4d2e;
            margin: 0;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .prof-card .form-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 6px;
        }

        .prof-card .form-control {
            padding: 10px 14px;
            border-radius: 12px;
            border: 1.5px solid #cbd5e1;
            background: #f8fafc;
            font-size: 0.88rem;
            transition: all 0.2s ease;
        }

        .prof-card .form-control:focus {
            background: #ffffff;
            border-color: var(--prof-teal);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.14);
        }

        .password-input-group {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            cursor: pointer;
            z-index: 5;
            padding: 4px;
        }

        .toggle-password:hover {
            color: var(--prof-teal);
        }

        /* Executive Wartil Buttons */
        .btn-prof-primary {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 100%);
            color: #ffffff !important;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.88rem;
            padding: 10px 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 6px 16px rgba(13, 148, 136, 0.24);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            text-decoration: none;
        }

        .btn-prof-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(13, 148, 136, 0.32);
        }

        .btn-prof-dark {
            background: #0f172a;
            color: #ffffff !important;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.88rem;
            padding: 10px 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: transform 0.2s ease, background 0.2s ease;
        }

        .btn-prof-dark:hover {
            background: #1e293b;
            transform: translateY(-1px);
        }

        /* Owner Full-Access Gold Card */
        .owner-authority-card {
            background: linear-gradient(135deg, #fffbeb 0%, #fdf5e6 55%, #f0fdfa 100%);
            border: 1.5px solid #d4a753;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 10px 28px rgba(212, 167, 83, 0.14);
            margin-bottom: 20px;
        }

        .owner-crown-icon {
            width: 54px;
            height: 54px;
            border-radius: 16px;
            background: linear-gradient(135deg, #d4a753 0%, #b45309 100%);
            color: #ffffff;
            font-size: 1.45rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 8px 18px rgba(180, 83, 9, 0.25);
        }

        /* Supervisor 4 Compact Mini-KPI Pills */
        .mini-kpi-tile {
            background: #ffffff;
            border: 1px solid var(--prof-border);
            border-radius: 16px;
            padding: 14px 16px;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.03);
        }

        .mini-kpi-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        /* Scope & Role Chips */
        .prof-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .chip-teal { background: #f0fdfa; color: #0f766e; border: 1px solid #99f6e4; }
        .chip-emerald { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .chip-amber { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
        .chip-rose { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
        .chip-indigo { background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; }
        .chip-slate { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }

        /* Read-Only Effective Permissions Matrix */
        .perm-filter-pill {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #475569;
            border-radius: 999px;
            padding: 6px 14px;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.18s ease;
        }

        .perm-filter-pill.active {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 100%);
            border-color: transparent;
            color: #ffffff;
        }

        .perm-module-box {
            border: 1.5px solid #e2e8f0;
            border-radius: 16px;
            padding: 14px 16px;
            background: #f8fafc;
            height: 100%;
            transition: border-color 0.18s ease;
        }

        .perm-module-box.has-access {
            background: #ffffff;
            border-color: rgba(13, 148, 136, 0.35);
        }

        .perm-action-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 700;
        }

        .perm-action-role { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .perm-action-override { background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; }
        .perm-action-denied { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
        .perm-action-none { background: #f1f5f9; color: #94a3b8; border: 1px solid #e2e8f0; }

        .readonly-notice {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 0.8rem;
            color: #475569;
        }

        /* Executive Toasts */
        .fixed-alert-container {
            position: fixed;
            top: 24px;
            right: 24px;
            z-index: 10000;
            width: 330px;
            max-width: calc(100vw - 24px);
            pointer-events: none;
        }

        .custom-toast {
            pointer-events: auto;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-radius: 14px;
            margin-bottom: 12px;
            overflow: hidden;
            border-right: 5px solid transparent;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.12);
        }

        .custom-toast.success { border-right-color: #0d9488; }
        .custom-toast.error { border-right-color: #e11d48; }

        @media (max-width: 767.98px) {
            .prof-page {
                padding: 14px 12px 36px;
            }

            .prof-hero {
                padding: 18px 16px;
                border-radius: 18px;
            }

            .prof-avatar-circle {
                width: 64px;
                height: 64px;
                font-size: 1.3rem;
            }

            .prof-card {
                padding: 18px 16px;
            }

            .btn-prof-primary,
            .btn-prof-dark {
                width: 100%;
            }
        }
    </style>
@endsection

@section('content')
    @php
        $displayUser = $user ?? Auth::user();
        $nameParts = preg_split('/\s+/u', trim((string) $displayUser->name), -1, PREG_SPLIT_NO_EMPTY);
        $avatarInitials = count($nameParts) >= 2
            ? mb_substr($nameParts[0], 0, 1, 'UTF-8') . mb_substr($nameParts[1], 0, 1, 'UTF-8')
            : mb_substr((string) $displayUser->name, 0, 2, 'UTF-8');
    @endphp

    {{-- Executive Flash Toasts --}}
    <div class="fixed-alert-container">
        @if (session('success'))
            <div class="custom-toast success p-3" role="alert">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-circle-check text-success fs-5"></i>
                        <div>
                            <div class="fw-bold small text-dark">تم بنجاح</div>
                            <div class="small text-muted">{{ session('success') }}</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-sm" onclick="this.closest('.custom-toast').remove()"></button>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="custom-toast error p-3" role="alert">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation text-danger fs-5"></i>
                        <div>
                            <div class="fw-bold small text-dark">تنبيه</div>
                            <div class="small text-muted">{{ session('error') }}</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-sm" onclick="this.closest('.custom-toast').remove()"></button>
                </div>
            </div>
        @endif

        @if ($errors->any())
            @foreach ($errors->all() as $error)
                <div class="custom-toast error p-3" role="alert">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fa-solid fa-circle-exclamation text-danger fs-5"></i>
                            <div>
                                <div class="fw-bold small text-dark">خطأ في البيانات</div>
                                <div class="small text-muted">{{ $error }}</div>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-sm" onclick="this.closest('.custom-toast').remove()"></button>
                    </div>
                </div>
            @endforeach
        @endif
    </div>

    <div class="prof-page">
        {{-- Top Executive Identity Banner --}}
        <div class="prof-hero">
            <div class="row align-items-center g-3 position-relative" style="z-index: 1;">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-3 flex-wrap flex-sm-nowrap">
                        <span class="prof-avatar-circle">{{ $avatarInitials }}</span>
                        <div class="min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <h3 class="fw-bold mb-0 text-white">{{ $displayUser->name }}</h3>
                                @if ($isOwner)
                                    <span class="prof-hero-badge badge-gold">
                                        <i class="fa-solid fa-crown"></i>
                                        <span>مالك المنصة</span>
                                    </span>
                                @else
                                    <span class="prof-hero-badge">
                                        <i class="fa-solid fa-circle-check" style="color: #86efac;"></i>
                                        <span>{{ $profileSummary['status_label'] ?? 'نشط' }}</span>
                                    </span>
                                @endif
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-3 small opacity-90 mb-2">
                                <span dir="ltr"><i class="fa-regular fa-envelope ms-1"></i> {{ $displayUser->email }}</span>
                                @if ($supervisor && filled($supervisor->phone))
                                    <span dir="ltr"><i class="fa-solid fa-phone ms-1"></i> {{ $supervisor->phone }}</span>
                                @endif
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                @if ($supervisor)
                                    <span class="prof-hero-badge">
                                        <i class="fa-solid fa-building-user"></i>
                                        <span>القسم: {{ $supervisor->department?->name ?? 'غير محدد' }}</span>
                                    </span>
                                    @if ($supervisor->manager)
                                        <span class="prof-hero-badge">
                                            <i class="fa-solid fa-user-tie"></i>
                                            <span>المدير المباشر: {{ $supervisor->manager->name }}</span>
                                        </span>
                                    @endif
                                @else
                                    <span class="prof-hero-badge">
                                        <i class="fa-solid fa-shield-halved"></i>
                                        <span>صلاحيات إدارية كاملة — منصة ورتّل</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 text-lg-start">
                    <div class="d-inline-flex flex-column align-items-lg-end gap-1 px-3 py-2 rounded-4"
                        style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.18);">
                        <span class="small opacity-75">
                            <i class="fa-regular fa-clock ms-1"></i> آخر تسجيل دخول
                        </span>
                        <span class="fw-bold small" dir="ltr">
                            {{ $profileSummary['last_login_label'] ?? now()->format('Y-m-d h:i A') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2-Column Executive Layout --}}
        <div class="row g-4">
            {{-- COLUMN 1: ACCOUNT & SECURITY SETTINGS --}}
            <div class="col-12 col-xl-5">
                {{-- 1. Personal Info Form --}}
                <div class="prof-card">
                    <div class="prof-card-head">
                        <h6 class="prof-card-title">
                            <i class="fa-regular fa-id-card text-success"></i>
                            <span>المعلومات الشخصية</span>
                        </h6>
                    </div>

                    <form action="{{ route('profile.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">الاسم الكامل <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name"
                                    value="{{ old('name', $displayUser->name) }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">البريد الإلكتروني <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" name="email" dir="ltr"
                                    value="{{ old('email', $displayUser->email) }}" required>
                            </div>
                            @if ($supervisor)
                                <div class="col-12">
                                    <label class="form-label">رقم الهاتف (اختياري)</label>
                                    <input type="text" class="form-control" name="phone" dir="ltr"
                                        value="{{ old('phone', $supervisor->phone) }}" placeholder="+2010...">
                                </div>
                            @endif
                        </div>

                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="btn-prof-primary">
                                <i class="fa-solid fa-check"></i>
                                <span>تحديث البيانات</span>
                            </button>
                        </div>
                    </form>
                </div>

                {{-- 2. Password Security Form --}}
                <div class="prof-card">
                    <div class="prof-card-head">
                        <h6 class="prof-card-title">
                            <i class="fa-solid fa-lock text-danger"></i>
                            <span>الحماية وتغيير كلمة المرور</span>
                        </h6>
                    </div>

                    <form action="{{ route('password.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label class="form-label">كلمة المرور الحالية <span class="text-danger">*</span></label>
                            <div class="password-input-group">
                                <input type="password" class="form-control" name="current_password" placeholder="••••••••" required>
                                <i class="fa-regular fa-eye toggle-password" onclick="togglePass(this)"></i>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label">كلمة المرور الجديدة <span class="text-danger">*</span></label>
                                <div class="password-input-group">
                                    <input type="password" class="form-control" name="new_password" placeholder="8 أحرف على الأقل" required minlength="8">
                                    <i class="fa-regular fa-eye toggle-password" onclick="togglePass(this)"></i>
                                </div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">تأكيد كلمة المرور <span class="text-danger">*</span></label>
                                <div class="password-input-group">
                                    <input type="password" class="form-control" name="new_password_confirmation" placeholder="أعد إدخال كلمة المرور" required minlength="8">
                                    <i class="fa-regular fa-eye toggle-password" onclick="togglePass(this)"></i>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="btn-prof-dark">
                                <i class="fa-solid fa-key"></i>
                                <span>تغيير كلمة المرور</span>
                            </button>
                        </div>
                    </form>
                </div>

                {{-- 3. Platform Support Contact Channels (Settings Edit Permission Only) --}}
                @canPerm('settings', 'edit')
                    <div class="prof-card">
                        <div class="prof-card-head">
                            <h6 class="prof-card-title">
                                <i class="fa-solid fa-headset text-success"></i>
                                <span>قنوات الدعم الفني</span>
                            </h6>
                            <span class="badge bg-light text-muted border rounded-pill px-2 py-1 small">تظهر للطلاب في التطبيق</span>
                        </div>

                        <form action="{{ route('settings.contact.update') }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label class="form-label">بريد الدعم</label>
                                    <input type="email" class="form-control" name="email" dir="ltr"
                                        value="{{ $contact->email ?? '' }}" placeholder="support@wartil.com" required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label">واتساب / هاتف</label>
                                    <input type="text" class="form-control" name="phone" dir="ltr"
                                        value="{{ $contact->phone ?? '' }}" placeholder="+201xxxxxxxxx" required>
                                </div>
                            </div>
                            <div class="mt-4 d-flex justify-content-end">
                                <button type="submit" class="btn-prof-primary">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    <span>حفظ الإعدادات</span>
                                </button>
                            </div>
                        </form>
                    </div>
                @endcanPerm
            </div>

            {{-- COLUMN 2: ROLES, DATA SCOPE & EFFECTIVE PERMISSIONS SHOWCASE --}}
            <div class="col-12 col-xl-7">
                @if ($isOwner)
                    {{-- Platform Owner Full-Access Card --}}
                    <div class="owner-authority-card">
                        <div class="d-flex align-items-start gap-3 flex-wrap flex-sm-nowrap">
                            <span class="owner-crown-icon"><i class="fa-solid fa-crown"></i></span>
                            <div class="flex-grow-1">
                                <span class="badge rounded-pill mb-2 px-3 py-1 fw-bold"
                                    style="background: #d4a753; color: #ffffff;">
                                    Super Admin — أعلى مستوى صلاحية
                                </span>
                                <h5 class="fw-bold mb-2" style="color: #1a4d2e;">
                                    مالك المنصة (Super Admin) — صلاحيات كاملة غير مقيدة على جميع الوحدات والسجلات
                                </h5>
                                <p class="small text-muted mb-3" style="line-height: 1.8;">
                                    يمتلك حسابك تجاوزاً تلقائياً كاملاً لجميع القيود ونطاقات البيانات والحقول الحساسة، مع حق إنشاء الأقسام وقوالب الأدوار وإدارة المشرفين وإيقاف أي جلسة فوراً.
                                </p>

                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <span class="prof-chip chip-emerald">
                                        <i class="fa-solid fa-cubes"></i>
                                        <span>{{ $totalSystemModules }} وحدة متاحة بالكامل</span>
                                    </span>
                                    <span class="prof-chip chip-teal">
                                        <i class="fa-solid fa-shield-check"></i>
                                        <span>{{ $totalSystemActions }} إجراء مفعّل</span>
                                    </span>
                                    <span class="prof-chip chip-amber">
                                        <i class="fa-solid fa-eye"></i>
                                        <span>لا توجد حقول محجوبة</span>
                                    </span>
                                </div>

                                <a href="{{ route('admin.supervisors.index') }}" class="btn-prof-primary">
                                    <i class="fa-solid fa-user-shield"></i>
                                    <span>الانتقال إلى إدارة المشرفين والصلاحيات</span>
                                </a>
                            </div>
                        </div>
                    </div>
                @elseif ($supervisor)
                    {{-- 1. Four Compact Mini-KPI Pills --}}
                    <div class="row g-3 mb-3">
                        <div class="col-6 col-md-3">
                            <div class="mini-kpi-tile">
                                <div>
                                    <div class="small text-muted fw-semibold">الوحدات المتاحة</div>
                                    <div class="fs-4 fw-bold" style="color: #1a4d2e;">{{ $profileSummary['accessible_modules_count'] }}</div>
                                </div>
                                <span class="mini-kpi-icon" style="background: #ccfbf1; color: #0d9488;">
                                    <i class="fa-solid fa-cubes"></i>
                                </span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="mini-kpi-tile">
                                <div>
                                    <div class="small text-muted fw-semibold">إجمالي الصلاحيات</div>
                                    <div class="fs-4 fw-bold text-success">{{ $profileSummary['granted_actions_count'] }}</div>
                                </div>
                                <span class="mini-kpi-icon" style="background: #dcfce7; color: #15803d;">
                                    <i class="fa-solid fa-shield-halved"></i>
                                </span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="mini-kpi-tile">
                                <div>
                                    <div class="small text-muted fw-semibold">الأدوار المسندة</div>
                                    <div class="fs-4 fw-bold text-primary">{{ $profileSummary['assigned_roles_count'] }}</div>
                                </div>
                                <span class="mini-kpi-icon" style="background: #eef2ff; color: #4338ca;">
                                    <i class="fa-solid fa-key"></i>
                                </span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="mini-kpi-tile">
                                <div>
                                    <div class="small text-muted fw-semibold">الحقول المحجوبة</div>
                                    <div class="fs-4 fw-bold" style="color: #be123c;">{{ $profileSummary['hidden_fields_count'] }}</div>
                                </div>
                                <span class="mini-kpi-icon" style="background: #fff1f2; color: #e11d48;">
                                    <i class="fa-solid fa-eye-slash"></i>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Organization, Assigned Roles, Data Scope & Hidden Sensitive Fields Card --}}
                    <div class="prof-card">
                        <div class="prof-card-head">
                            <h6 class="prof-card-title">
                                <i class="fa-solid fa-sitemap text-success"></i>
                                <span>الهيكل التنظيمي، الأدوار، ونطاق البيانات</span>
                            </h6>
                            <span class="prof-chip chip-slate">
                                <i class="fa-solid fa-lock"></i> للعرض فقط
                            </span>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <div class="p-3 rounded-4 bg-light border h-100">
                                    <div class="small text-muted fw-bold mb-1">القسم والمدير المباشر</div>
                                    <div class="fw-bold text-dark mb-1">
                                        <i class="fa-solid fa-building-user text-success ms-1"></i>
                                        {{ $supervisor->department?->name ?? 'بدون قسم محدد' }}
                                    </div>
                                    <div class="small text-muted">
                                        <i class="fa-solid fa-user-tie ms-1"></i>
                                        المدير المباشر: <strong>{{ $supervisor->manager?->name ?? 'الإدارة العليا' }}</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="p-3 rounded-4 bg-light border h-100">
                                    <div class="small text-muted fw-bold mb-2">قوالب الأدوار المسندة</div>
                                    <div class="d-flex flex-wrap gap-2">
                                        @forelse ($supervisor->roles as $role)
                                            <span class="prof-chip chip-teal">
                                                <i class="fa-solid fa-key"></i>
                                                <span>{{ $role->name }}</span>
                                            </span>
                                        @empty
                                            <span class="small text-muted">لا توجد قوالب أدوار مسندة حالياً.</span>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Effective Data Scope Box --}}
                        <div class="p-3 rounded-4 border mb-3" style="background: #f0fdfa; border-color: #99f6e4 !important;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <div class="fw-bold small" style="color: #1a4d2e;">
                                    <i class="fa-solid fa-layer-group text-success ms-1"></i>
                                    نطاق البيانات الفعلي:
                                </div>
                                <span class="prof-chip chip-emerald">{{ $scopeShowcase['label'] }}</span>
                            </div>

                            @if (
                                ! empty($scopeShowcase['countries'])
                                || ! empty($scopeShowcase['tracks'])
                                || ! empty($scopeShowcase['categories'])
                                || $scopeShowcase['assigned_students_count'] > 0
                                || $scopeShowcase['assigned_teachers_count'] > 0
                            )
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    @foreach ($scopeShowcase['countries'] as $countryName)
                                        <span class="prof-chip chip-teal"><i class="fa-solid fa-globe"></i> {{ $countryName }}</span>
                                    @endforeach
                                    @foreach ($scopeShowcase['tracks'] as $trackName)
                                        <span class="prof-chip chip-indigo"><i class="fa-solid fa-route"></i> {{ $trackName }}</span>
                                    @endforeach
                                    @foreach ($scopeShowcase['categories'] as $catName)
                                        <span class="prof-chip chip-amber"><i class="fa-solid fa-award"></i> {{ $catName }}</span>
                                    @endforeach
                                    @if ($scopeShowcase['assigned_students_count'] > 0)
                                        <span class="prof-chip chip-teal"><i class="fa-solid fa-users"></i> {{ $scopeShowcase['assigned_students_count'] }} طالب مسند</span>
                                    @endif
                                    @if ($scopeShowcase['assigned_teachers_count'] > 0)
                                        <span class="prof-chip chip-teal"><i class="fa-solid fa-chalkboard-user"></i> {{ $scopeShowcase['assigned_teachers_count'] }} معلم مسند</span>
                                    @endif
                                </div>
                            @else
                                <div class="small text-muted">
                                    @if ($scopeShowcase['key'] === 'all')
                                        يُتاح لك استعراض جميع السجلات داخل الوحدات المصرح لك بها فقط.
                                    @elseif ($scopeShowcase['key'] === 'department')
                                        مقتصر على بيانات القسم والفريق التابع لك.
                                    @else
                                        مقتصر على السجلات المحددة أو المسندة لحسابك من الإدارة العليا.
                                    @endif
                                </div>
                            @endif
                        </div>

                        {{-- Hidden Sensitive Fields --}}
                        <div>
                            <div class="small fw-bold text-dark mb-2">
                                <i class="fa-solid fa-eye-slash text-danger ms-1"></i>
                                الحقول الحساسة المحجوبة عن حسابك
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                @forelse ($hiddenFieldsShowcase as $hf)
                                    <span class="prof-chip chip-rose">
                                        <i class="fa-solid fa-eye-slash"></i>
                                        <span>{{ $hf['label'] }} محجوبة</span>
                                    </span>
                                @empty
                                    <span class="prof-chip chip-emerald">
                                        <i class="fa-solid fa-circle-check"></i>
                                        <span>لا توجد حقول محجوبة</span>
                                    </span>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- 3. Interactive Read-Only Effective Permissions Matrix --}}
                    <div class="prof-card">
                        <div class="prof-card-head">
                            <div>
                                <h6 class="prof-card-title">
                                    <i class="fa-solid fa-shield-halved text-success"></i>
                                    <span>مصفوفة صلاحياتك الفعلية</span>
                                </h6>
                                <div class="small text-muted mt-1">
                                    الاستثناءات الفردية:
                                    <span class="text-success fw-bold">{{ $profileSummary['allow_overrides_count'] }} سماح</span>
                                    •
                                    <span class="text-danger fw-bold">{{ $profileSummary['deny_overrides_count'] }} منع صريح</span>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <input type="text" id="profilePermSearch" class="form-control form-control-sm"
                                    style="width: 210px;" placeholder="ابحث عن صفحة أو صلاحية...">
                                <button type="button" class="perm-filter-pill active" data-perm-filter="allowed">المسموحة فقط</button>
                                <button type="button" class="perm-filter-pill" data-perm-filter="all">الكل</button>
                            </div>
                        </div>

                        <div class="row g-3 mb-3" id="profilePermsGrid">
                            @foreach ($permissionModulesShowcase as $mod)
                                @php
                                    $searchHaystack = mb_strtolower($mod['label'].' '.$mod['key'].' '.collect($mod['actions'])->pluck('label')->implode(' '));
                                @endphp
                                <div class="col-md-6 prof-perm-card-col {{ ! $mod['has_any_granted'] ? 'd-none' : '' }}"
                                    data-has-access="{{ $mod['has_any_granted'] ? '1' : '0' }}"
                                    data-search="{{ $searchHaystack }}">
                                    <div class="perm-module-box {{ $mod['has_any_granted'] ? 'has-access' : '' }}">
                                        <div class="d-flex align-items-center justify-content-between gap-2 pb-2 mb-2 border-bottom">
                                            <div class="fw-bold small text-dark d-flex align-items-center gap-2">
                                                <i class="fa-solid {{ $mod['icon'] }} text-success"></i>
                                                <span>{{ $mod['label'] }}</span>
                                            </div>
                                            <span class="badge {{ $mod['has_any_granted'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill">
                                                {{ $mod['granted_count'] }} / {{ $mod['total_actions'] }}
                                            </span>
                                        </div>

                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($mod['actions'] as $act)
                                                @if ($act['source'] === 'override')
                                                    <span class="perm-action-pill perm-action-override">
                                                        <i class="fa-solid fa-star"></i>
                                                        <span>{{ $act['label'] }} (استثناء سماح)</span>
                                                    </span>
                                                @elseif ($act['allowed'])
                                                    <span class="perm-action-pill perm-action-role">
                                                        <i class="fa-solid fa-check"></i>
                                                        <span>{{ $act['label'] }}</span>
                                                    </span>
                                                @elseif ($act['source'] === 'denied')
                                                    <span class="perm-action-pill perm-action-denied">
                                                        <i class="fa-solid fa-ban"></i>
                                                        <span>{{ $act['label'] }} (منع صريح)</span>
                                                    </span>
                                                @else
                                                    <span class="perm-action-pill perm-action-none js-ungranted-pill d-none">
                                                        <i class="fa-solid fa-minus"></i>
                                                        <span>{{ $act['label'] }}</span>
                                                    </span>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="readonly-notice d-flex align-items-center gap-2">
                            <i class="fa-solid fa-circle-info text-success"></i>
                            <span>تُدار الصلاحيات ونطاق البيانات من قِبل الإدارة العليا فقط.</span>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        function togglePass(icon) {
            const input = icon.previousElementSibling;
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            setTimeout(() => {
                document.querySelectorAll('.custom-toast').forEach(toast => {
                    toast.style.transition = 'opacity 0.4s ease';
                    toast.style.opacity = '0';
                    setTimeout(() => toast.remove(), 400);
                });
            }, 5000);

            const searchInput = document.getElementById('profilePermSearch');
            const filterButtons = document.querySelectorAll('.perm-filter-pill');
            const moduleCols = document.querySelectorAll('.prof-perm-card-col');
            let activeFilter = 'allowed';

            function applyProfilePermsFilter() {
                const query = (searchInput?.value || '').trim().toLowerCase();

                moduleCols.forEach(col => {
                    const hasAccess = col.getAttribute('data-has-access') === '1';
                    const haystack = col.getAttribute('data-search') || '';
                    const matchesFilter = activeFilter === 'all' || hasAccess;
                    const matchesQuery = query === '' || haystack.includes(query);

                    col.classList.toggle('d-none', !(matchesFilter && matchesQuery));

                    col.querySelectorAll('.js-ungranted-pill').forEach(pill => {
                        pill.classList.toggle('d-none', activeFilter !== 'all');
                    });
                });
            }

            filterButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    activeFilter = btn.getAttribute('data-perm-filter') || 'allowed';
                    filterButtons.forEach(b => b.classList.toggle('active', b === btn));
                    applyProfilePermsFilter();
                });
            });

            searchInput?.addEventListener('input', applyProfilePermsFilter);
        });
    </script>
@endsection
