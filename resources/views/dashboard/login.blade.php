<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - لوحة تحكم ورتل</title>
    <link rel="icon" href="{{ asset('images/mainlogo.png') }}" type="image/png">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --wartil-dark: #1a4d2e;
            --wartil-teal: #0d9488;
            --wartil-gold: #c49a46;
            --wartil-soft: #f0fdfa;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
        }

        html,
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #f8fafc;
            color: var(--text-main);
            min-height: 100%;
            overflow-x: hidden;
            overflow-y: auto;
        }

        @keyframes fadeSlideIn {
            from {
                opacity: 0;
                transform: translateY(14px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-wrapper {
            min-height: 100vh;
            width: 100%;
            display: flex;
            flex-direction: row;
        }

        /* --- Right Side (RTL): Clean Form Panel --- */
        .login-side {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 24px;
            background: #ffffff;
        }

        .login-card {
            width: 100%;
            max-width: 440px;
            animation: fadeSlideIn 0.45s ease both;
        }

        .mobile-brand-banner {
            display: none;
            background: linear-gradient(135deg, var(--wartil-dark) 0%, var(--wartil-teal) 100%);
            color: #ffffff;
            padding: 24px 20px;
            border-radius: 20px 20px 0 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .brand-logo-wrap {
            width: 72px;
            height: 72px;
            border-radius: 20px;
            background: var(--wartil-soft);
            border: 1px solid #ccfbf1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px;
            margin-bottom: 18px;
            box-shadow: 0 8px 20px -6px rgba(13, 148, 136, 0.18);
        }

        .brand-logo-wrap img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .welcome-title {
            font-weight: 800;
            font-size: 1.75rem;
            color: var(--wartil-dark);
            margin-bottom: 6px;
        }

        .welcome-sub {
            color: var(--text-muted);
            font-size: 0.92rem;
            margin-bottom: 28px;
        }

        /* --- Inputs & Non-Overlapping Eye Toggle --- */
        .field-label {
            font-weight: 700;
            font-size: 0.85rem;
            color: #334155;
            margin-bottom: 6px;
            display: block;
        }

        .auth-input-group {
            display: flex;
            align-items: stretch;
            border: 1.5px solid var(--border-color);
            border-radius: 13px;
            background: #f8fafc;
            overflow: hidden;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        }

        .auth-input-group:focus-within {
            background: #ffffff;
            border-color: var(--wartil-teal);
            box-shadow: 0 0 0 4px rgba(13, 148, 136, 0.12);
        }

        .auth-input-group.is-invalid {
            border-color: #dc2626;
            background: #fffafa;
        }

        .auth-input-group.is-invalid:focus-within {
            box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.12);
        }

        .auth-input-group.is-valid {
            border-color: #16a34a;
        }

        .auth-input-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 14px;
            color: #94a3b8;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .auth-input-group:focus-within .auth-input-icon {
            color: var(--wartil-teal);
        }

        .auth-input-group.is-invalid .auth-input-icon {
            color: #dc2626;
        }

        .auth-input {
            flex: 1;
            border: none !important;
            background: transparent !important;
            padding: 13px 10px;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-main);
            outline: none !important;
            box-shadow: none !important;
            width: 100%;
            min-width: 0;
        }

        .auth-input.is-invalid,
        .auth-input.is-valid {
            background-image: none !important;
            padding-left: 10px !important;
            padding-right: 10px !important;
        }

        .toggle-pass-btn {
            border: none;
            background: transparent;
            color: #64748b;
            padding: 0 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: color 0.18s ease, background-color 0.18s ease;
        }

        .toggle-pass-btn:hover {
            color: var(--wartil-dark);
            background: rgba(15, 23, 42, 0.04);
        }

        .field-feedback {
            font-size: 0.8rem;
            font-weight: 700;
            color: #dc2626;
            margin-top: 6px;
            display: none;
        }

        .field-feedback.show {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        /* --- Submit Button --- */
        .btn-login {
            width: 100%;
            padding: 14px 20px;
            border-radius: 13px;
            border: none;
            background: linear-gradient(135deg, var(--wartil-dark) 0%, var(--wartil-teal) 100%);
            color: #ffffff;
            font-weight: 800;
            font-size: 1rem;
            box-shadow: 0 8px 20px -4px rgba(13, 148, 136, 0.36);
            transition: transform 0.2s ease, box-shadow 0.2s ease, opacity 0.2s ease;
        }

        .btn-login:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px -4px rgba(13, 148, 136, 0.44);
        }

        .btn-login:disabled {
            opacity: 0.78;
            cursor: not-allowed;
        }

        .form-check-input:checked {
            background-color: var(--wartil-teal);
            border-color: var(--wartil-teal);
        }

        /* --- Left Side (RTL): Emerald & Gold Visual Panel --- */
        .visual-side {
            flex: 1;
            background: linear-gradient(145deg, #10331e 0%, var(--wartil-dark) 45%, var(--wartil-teal) 100%);
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px;
            color: #ffffff;
        }

        .visual-pattern {
            position: absolute;
            inset: 0;
            background-image:
                radial-gradient(rgba(196, 154, 70, 0.22) 1.2px, transparent 1.2px),
                radial-gradient(rgba(255, 255, 255, 0.08) 1px, transparent 1px);
            background-size: 36px 36px, 18px 18px;
            background-position: 0 0, 18px 18px;
        }

        .visual-glow {
            position: absolute;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(196, 154, 70, 0.22) 0%, transparent 70%);
            top: -110px;
            left: -110px;
            pointer-events: none;
        }

        .visual-glass-card {
            position: relative;
            z-index: 2;
            max-width: 440px;
            width: 100%;
            padding: 40px 36px;
            background: rgba(255, 255, 255, 0.09);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-radius: 28px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            text-align: center;
            animation: fadeSlideIn 0.6s ease 0.1s both;
        }

        .visual-emblem {
            width: 82px;
            height: 82px;
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(196, 154, 70, 0.45);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 2.3rem;
            color: var(--wartil-gold);
            margin-bottom: 22px;
        }

        .security-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(15, 23, 42, 0.28);
            border: 1px solid rgba(196, 154, 70, 0.35);
            border-radius: 999px;
            padding: 8px 16px;
            font-size: 0.78rem;
            font-weight: 700;
            color: #fef3c7;
            margin-top: 22px;
        }

        /* --- Mobile & Tablet (< 992px) --- */
        @media (max-width: 991.98px) {
            .visual-side {
                display: none;
            }

            .login-side {
                background: linear-gradient(160deg, #f0fdfa 0%, #f8fafc 100%);
                padding: 20px 16px;
            }

            .login-card {
                background: #ffffff;
                border-radius: 20px;
                border: 1px solid var(--border-color);
                box-shadow: 0 16px 36px -10px rgba(15, 23, 42, 0.1);
                overflow: hidden;
            }

            .mobile-brand-banner {
                display: block;
            }

            .desktop-brand-header {
                display: none;
            }

            .login-form-body {
                padding: 24px 20px 26px;
            }
        }
    </style>
</head>

<body>
    <div class="login-wrapper">
        {{-- Form Panel --}}
        <main class="login-side">
            <div class="login-card">
                {{-- Mobile Compact Brand Banner --}}
                <div class="mobile-brand-banner">
                    <div class="bg-white rounded-4 d-inline-flex align-items-center justify-content-center p-2 mb-2 shadow-sm"
                        style="width: 58px; height: 58px;">
                        <img src="{{ asset('images/mainlogo.png') }}" alt="ورتل" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                    </div>
                    <h4 class="fw-bold m-0 text-white">لوحة تحكم ورتل</h4>
                    <small class="text-white text-opacity-75">تسجيل دخول الإدارة الآمن</small>
                </div>

                <div class="login-form-body">
                    {{-- Desktop Brand Header --}}
                    <div class="desktop-brand-header text-center">
                        <div class="brand-logo-wrap">
                            <img src="{{ asset('images/mainlogo.png') }}" alt="شعار ورتل">
                        </div>
                        <h1 class="welcome-title">مرحباً بعودتك!</h1>
                        <p class="welcome-sub">سجّل الدخول للوصول إلى لوحة إدارة منصة ورتل</p>
                    </div>

                    {{-- Session Flash Alerts --}}
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm small fw-bold d-flex align-items-center gap-2 mb-3 js-auto-dismiss" role="alert">
                            <i class="fa-solid fa-circle-check fs-5"></i>
                            <span class="flex-grow-1">{{ session('success') }}</span>
                            <button type="button" class="btn-close shadow-none" data-bs-dismiss="alert" aria-label="إغلاق"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm small fw-bold d-flex align-items-center gap-2 mb-3" role="alert">
                            <i class="fa-solid fa-circle-exclamation fs-5"></i>
                            <span class="flex-grow-1">{{ session('error') }}</span>
                            <button type="button" class="btn-close shadow-none" data-bs-dismiss="alert" aria-label="إغلاق"></button>
                        </div>
                    @endif

                    <form action="{{ route('admin.login.post') }}" method="POST" id="adminLoginForm" novalidate>
                        @csrf

                        {{-- Email --}}
                        <div class="mb-3">
                            <label for="emailInput" class="field-label">البريد الإلكتروني</label>
                            <div class="auth-input-group @error('email') is-invalid @enderror" id="emailGroup">
                                <span class="auth-input-icon"><i class="fa-regular fa-envelope"></i></span>
                                <input type="email" name="email" id="emailInput"
                                    class="auth-input @error('email') is-invalid @enderror"
                                    value="{{ old('email') }}" placeholder="admin@wartil.com"
                                    autocomplete="email" dir="ltr" required>
                            </div>
                            <div class="field-feedback @error('email') show @enderror" id="emailFeedback" role="alert">
                                @error('email')
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span>{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        {{-- Password --}}
                        <div class="mb-3">
                            <label for="passwordInput" class="field-label">كلمة المرور</label>
                            <div class="auth-input-group @error('password') is-invalid @enderror" id="passwordGroup">
                                <span class="auth-input-icon"><i class="fa-solid fa-lock"></i></span>
                                <input type="password" name="password" id="passwordInput"
                                    class="auth-input @error('password') is-invalid @enderror"
                                    placeholder="••••••••" autocomplete="current-password" dir="ltr" required>
                                <button type="button" class="toggle-pass-btn" id="togglePasswordBtn"
                                    aria-label="إظهار أو إخفاء كلمة المرور" title="إظهار / إخفاء">
                                    <i class="fa-regular fa-eye" id="eyeIcon"></i>
                                </button>
                            </div>
                            <div class="field-feedback @error('password') show @enderror" id="passwordFeedback" role="alert">
                                @error('password')
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span>{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        {{-- Remember Me --}}
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="form-check m-0">
                                <input class="form-check-input" type="checkbox" name="remember" value="1"
                                    id="rememberMe" {{ old('remember') ? 'checked' : '' }} style="cursor: pointer;">
                                <label class="form-check-label small fw-bold text-muted" for="rememberMe" style="cursor: pointer;">
                                    تذكرني على هذا الجهاز
                                </label>
                            </div>
                            <span class="small text-muted">
                                <i class="fa-solid fa-shield-halved text-success me-1"></i> اتصال آمن
                            </span>
                        </div>

                        <button type="submit" class="btn-login" id="loginSubmitBtn">
                            <span class="js-btn-text"><i class="fa-solid fa-right-to-bracket me-2"></i> تسجيل الدخول</span>
                            <span class="js-btn-spinner d-none">
                                <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                                جاري تسجيل الدخول...
                            </span>
                        </button>
                    </form>

                    <div class="text-center mt-4 pt-3 border-top">
                        <small class="text-muted">&copy; {{ date('Y') }} منصة ورتل لتعليم القرآن الكريم</small>
                    </div>
                </div>
            </div>
        </main>

        {{-- Visual Brand Panel (Desktop lg+) --}}
        <aside class="visual-side">
            <div class="visual-pattern"></div>
            <div class="visual-glow"></div>
            <div class="visual-glass-card">
                <div class="visual-emblem">
                    <i class="fa-solid fa-book-quran"></i>
                </div>
                <h2 class="fw-bold mb-3">ورتّل القرآن ترتيلاً</h2>
                <p class="text-white text-opacity-75 mb-0" style="line-height: 1.8;">
                    بوابة الإدارة المركزية لمتابعة الطلاب، المعلمين، الحلقات المباشرة، التسجيلات السحابية، والتقارير المالية لمنصة ورتل.
                </p>
                <div class="security-badge">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>نظام محمي بتشفير الجلسات ومنع محاولات الاختراق</span>
                </div>
            </div>
        </aside>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const form = document.getElementById('adminLoginForm');
            const emailInput = document.getElementById('emailInput');
            const passwordInput = document.getElementById('passwordInput');
            const emailGroup = document.getElementById('emailGroup');
            const passwordGroup = document.getElementById('passwordGroup');
            const emailFeedback = document.getElementById('emailFeedback');
            const passwordFeedback = document.getElementById('passwordFeedback');
            const toggleBtn = document.getElementById('togglePasswordBtn');
            const eyeIcon = document.getElementById('eyeIcon');
            const submitBtn = document.getElementById('loginSubmitBtn');

            const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
            let emailTouched = emailGroup.classList.contains('is-invalid');
            let passwordTouched = passwordGroup.classList.contains('is-invalid');

            function setFieldState(groupEl, inputEl, feedbackEl, errorMessage) {
                if (errorMessage) {
                    groupEl.classList.add('is-invalid');
                    groupEl.classList.remove('is-valid');
                    inputEl.classList.add('is-invalid');
                    inputEl.classList.remove('is-valid');
                    feedbackEl.innerHTML = `<i class="fa-solid fa-circle-exclamation"></i><span>${errorMessage}</span>`;
                    feedbackEl.classList.add('show');
                    return false;
                }

                groupEl.classList.remove('is-invalid');
                groupEl.classList.add('is-valid');
                inputEl.classList.remove('is-invalid');
                inputEl.classList.add('is-valid');
                feedbackEl.innerHTML = '';
                feedbackEl.classList.remove('show');
                return true;
            }

            function validateEmail() {
                const val = (emailInput.value || '').trim();
                if (val === '') {
                    return setFieldState(emailGroup, emailInput, emailFeedback, 'البريد الإلكتروني مطلوب');
                }
                if (!EMAIL_REGEX.test(val)) {
                    return setFieldState(emailGroup, emailInput, emailFeedback, 'صيغة البريد الإلكتروني غير صحيحة');
                }
                return setFieldState(emailGroup, emailInput, emailFeedback, null);
            }

            function validatePassword() {
                const val = passwordInput.value || '';
                if (val === '') {
                    return setFieldState(passwordGroup, passwordInput, passwordFeedback, 'كلمة المرور مطلوبة');
                }
                if (val.length < 6) {
                    return setFieldState(passwordGroup, passwordInput, passwordFeedback, 'كلمة المرور يجب ألا تقل عن 6 أحرف');
                }
                return setFieldState(passwordGroup, passwordInput, passwordFeedback, null);
            }

            emailInput.addEventListener('blur', () => {
                emailTouched = true;
                validateEmail();
            });

            emailInput.addEventListener('input', () => {
                if (emailTouched) validateEmail();
            });

            passwordInput.addEventListener('blur', () => {
                passwordTouched = true;
                validatePassword();
            });

            passwordInput.addEventListener('input', () => {
                if (passwordTouched) validatePassword();
            });

            toggleBtn.addEventListener('click', () => {
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                eyeIcon.classList.toggle('fa-eye', !isHidden);
                eyeIcon.classList.toggle('fa-eye-slash', isHidden);
                passwordInput.focus();
            });

            form.addEventListener('submit', (e) => {
                emailTouched = true;
                passwordTouched = true;

                const isEmailValid = validateEmail();
                const isPasswordValid = validatePassword();

                if (!isEmailValid || !isPasswordValid) {
                    e.preventDefault();
                    if (!isEmailValid) {
                        emailInput.focus();
                    } else {
                        passwordInput.focus();
                    }
                    return;
                }

                // Prevent double submits
                submitBtn.disabled = true;
                submitBtn.querySelector('.js-btn-text')?.classList.add('d-none');
                submitBtn.querySelector('.js-btn-spinner')?.classList.remove('d-none');
            });

            // Auto-dismiss success flash alerts after 5s
            setTimeout(() => {
                document.querySelectorAll('.js-auto-dismiss').forEach(el => {
                    const alertInst = bootstrap.Alert.getOrCreateInstance(el);
                    alertInst.close();
                });
            }, 5000);
        })();
    </script>
</body>

</html>
