<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفعيل حساب مشرف - ورتل</title>
    <link rel="icon" href="{{ asset('images/mainlogo.png') }}" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --wartil-teal: #0d9488;
            --wartil-deep: #1a4d2e;
            --wartil-bg: #f8fafc;
            --wartil-gold: #d4a753;
        }

        body {
            font-family: 'Cairo', sans-serif;
            background: radial-gradient(circle at 15% 15%, rgba(13, 148, 136, 0.12) 0%, transparent 45%),
                radial-gradient(circle at 85% 85%, rgba(212, 167, 83, 0.14) 0%, transparent 45%),
                var(--wartil-bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 14px;
            color: #1e293b;
        }

        .invite-card {
            width: 100%;
            max-width: 500px;
            background: #ffffff;
            border-radius: 24px;
            border: 1px solid rgba(13, 148, 136, 0.14);
            box-shadow: 0 22px 55px rgba(26, 77, 46, 0.1);
            overflow: hidden;
        }

        .invite-banner {
            background: linear-gradient(135deg, var(--wartil-deep) 0%, var(--wartil-teal) 100%);
            padding: 28px 24px;
            text-align: center;
            color: #ffffff;
        }

        .invite-logo {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.96);
            padding: 8px;
            margin: 0 auto 12px;
            object-fit: contain;
        }

        .info-chip-box {
            background: #f0fdfa;
            border: 1px solid #ccfbf1;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 20px;
        }

        .role-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #ffffff;
            border: 1px solid rgba(13, 148, 136, 0.25);
            color: var(--wartil-deep);
            padding: 3px 11px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .form-control {
            border-radius: 12px;
            min-height: 46px;
            border: 1.5px solid #e2e8f0;
        }

        .form-control:focus {
            border-color: var(--wartil-teal);
            box-shadow: 0 0 0 4px rgba(13, 148, 136, 0.12);
        }

        .btn-activate {
            background: linear-gradient(135deg, var(--wartil-teal) 0%, var(--wartil-deep) 100%);
            color: #ffffff;
            border: none;
            border-radius: 12px;
            min-height: 48px;
            font-weight: 800;
            width: 100%;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-activate:hover {
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(13, 148, 136, 0.28);
        }
    </style>
</head>

<body>
    <div class="invite-card">
        <div class="invite-banner">
            <img src="{{ asset('images/mainlogo.png') }}" alt="ورتل" class="invite-logo">
            <h4 class="fw-bold mb-1">تفعيل حساب مشرف</h4>
            <p class="small mb-0 opacity-75">منصة ورتل — لوحة الإدارة والإشراف</p>
        </div>

        <div class="p-4">
            @if (! $valid)
                <div class="text-center py-3">
                    <div class="mb-3 text-danger" style="font-size: 2.8rem;">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">تعذر إتمام التفعيل</h5>
                    <p class="text-muted small mb-4">
                        {{ $errors->first('token') ?: $reason }}
                    </p>
                    <a href="{{ route('admin.login') }}" class="btn btn-outline-success rounded-pill px-4 fw-bold">
                        <i class="fa-solid fa-right-to-bracket ms-1"></i>
                        الذهاب لتسجيل الدخول
                    </a>
                </div>
            @else
                <div class="info-chip-box">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small">الاسم</span>
                        <strong class="text-dark">{{ $supervisor->user->name }}</strong>
                    </div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small">البريد الإلكتروني</span>
                        <span class="fw-bold small text-dark" dir="ltr">{{ $supervisor->user->email }}</span>
                    </div>
                    @if ($supervisor->department)
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small">القسم</span>
                            <span class="fw-bold small text-success">{{ $supervisor->department->name }}</span>
                        </div>
                    @endif
                    @if ($supervisor->roles->isNotEmpty())
                        <div class="pt-2 mt-2 border-top d-flex flex-wrap gap-1 align-items-center">
                            <span class="text-muted small ms-1">الأدوار:</span>
                            @foreach ($supervisor->roles as $role)
                                <span class="role-pill"><i class="fa-solid fa-shield-halved text-success"></i> {{ $role->name }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger rounded-3 small">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="inviteActivateForm" method="POST"
                    action="{{ route('admin.supervisors.invite.activate', ['token' => $token]) }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="password" class="form-label fw-bold small">كلمة المرور الجديدة</label>
                        <input type="password" id="password" name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="8 أحرف على الأقل" minlength="8" required>
                        <div class="invalid-feedback" id="pwdError">كلمة المرور يجب ألا تقل عن 8 أحرف.</div>
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label fw-bold small">تأكيد كلمة المرور</label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                            class="form-control" placeholder="أعد كتابة كلمة المرور" minlength="8" required>
                        <div class="invalid-feedback" id="pwdConfirmError">تأكيد كلمة المرور غير مطابق.</div>
                    </div>

                    <button type="submit" class="btn btn-activate" id="activateBtn">
                        <i class="fa-solid fa-check-circle ms-1"></i>
                        تفعيل الحساب الآن
                    </button>
                </form>
            @endif
        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('inviteActivateForm');
            if (!form) return;

            const pwd = document.getElementById('password');
            const confirmPwd = document.getElementById('password_confirmation');
            const btn = document.getElementById('activateBtn');

            form.addEventListener('submit', function (e) {
                let valid = true;
                pwd.classList.remove('is-invalid');
                confirmPwd.classList.remove('is-invalid');

                if (!pwd.value || pwd.value.length < 8) {
                    pwd.classList.add('is-invalid');
                    valid = false;
                }

                if (confirmPwd.value !== pwd.value) {
                    confirmPwd.classList.add('is-invalid');
                    valid = false;
                }

                if (!valid) {
                    e.preventDefault();
                    return;
                }

                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm ms-2"></span> جاري التفعيل...';
            });
        })();
    </script>
</body>

</html>

