<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <title>تفعيل حساب مشرف - ورتل</title>
</head>

<body style="font-family: Tahoma, Arial, sans-serif; background-color: #f8fafc; margin: 0; padding: 24px; color: #1e293b;">
    <div style="max-width: 580px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; border: 1px solid #e2e8f0;">
        <div style="background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 100%); padding: 28px 24px; text-align: center; color: #ffffff;">
            <h2 style="margin: 0; font-size: 22px;">منصة ورتل — لوحة الإدارة</h2>
            <p style="margin: 8px 0 0; opacity: 0.9; font-size: 14px;">دعوة تفعيل حساب مشرف</p>
        </div>

        <div style="padding: 28px 24px; line-height: 1.8;">
            <p style="margin-top: 0; font-size: 16px;">السلام عليكم ورحمة الله وبركاته، <strong>{{ $supervisor->user?->name }}</strong></p>
            <p style="color: #475569; font-size: 14px;">
                تمت إضافتك إلى فريق الإشراف في منصة <strong>ورتل</strong>. يرجى الضغط على الزر أدناه لتعيين كلمة المرور الخاصة بك وتفعيل حسابك:
            </p>

            @if ($supervisor->department)
                <p style="font-size: 14px; margin: 8px 0;">
                    <strong>القسم:</strong> {{ $supervisor->department->name }}
                </p>
            @endif

            @if ($supervisor->roles->isNotEmpty())
                <p style="font-size: 14px; margin: 8px 0;">
                    <strong>الأدوار المسندة:</strong> {{ $supervisor->roles->pluck('name')->implode('، ') }}
                </p>
            @endif

            <div style="text-align: center; margin: 28px 0;">
                <a href="{{ $activationUrl }}"
                    style="display: inline-block; background: #0d9488; color: #ffffff; text-decoration: none; padding: 13px 28px; border-radius: 10px; font-weight: bold; font-size: 15px;">
                    تفعيل الحساب وتعيين كلمة المرور
                </a>
            </div>

            <p style="color: #64748b; font-size: 12px; margin-bottom: 8px;">
                هذا الرابط صالح لمرة واحدة فقط وينتهي في: <strong>{{ $expiresAtFormatted }}</strong>.
            </p>
            <p style="color: #94a3b8; font-size: 12px; word-break: break-all;">
                إذا واجهت مشكلة مع الزر، انسخ الرابط التالي وافتحه في المتصفح:<br>
                {{ $activationUrl }}
            </p>
        </div>
    </div>
</body>

</html>

