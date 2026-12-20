<!DOCTYPE html>
<html dir="rtl" lang="ar">

<head>
    <meta charset="UTF-8">
    <title>دليل استخدام نظام المشرفين والصلاحيات — ورتّل</title>
    <style>
        body {
            font-family: 'cairo', 'dejavusans', sans-serif;
            font-size: 12px;
            line-height: 1.75;
            color: #1e293b;
            direction: rtl;
            text-align: right;
        }

        .cover-header {
            background-color: #1a4d2e;
            color: #ffffff;
            padding: 20px 24px;
            border-radius: 10px;
            margin-bottom: 18px;
        }

        .cover-title {
            font-size: 20px;
            font-weight: bold;
            margin: 0 0 6px 0;
            color: #ffffff;
        }

        .cover-sub {
            font-size: 12px;
            color: #d1fae5;
            margin: 0;
        }

        .gold-bar {
            height: 4px;
            background-color: #d4a753;
            margin: 12px 0 18px 0;
        }

        h2 {
            color: #1a4d2e;
            font-size: 15px;
            border-bottom: 2px solid #0d9488;
            padding-bottom: 5px;
            margin: 18px 0 10px 0;
        }

        .card-box {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-right: 4px solid #0d9488;
            padding: 12px 14px;
            margin-bottom: 12px;
        }

        .example-box {
            background-color: #f0fdfa;
            border: 1px solid #99f6e4;
            border-right: 4px solid #1a4d2e;
            padding: 12px 14px;
            margin-bottom: 12px;
        }

        .warn-box {
            background-color: #fffbeb;
            border: 1px solid #fde68a;
            border-right: 4px solid #d4a753;
            padding: 12px 14px;
            margin-bottom: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            margin-bottom: 14px;
        }

        th,
        td {
            border: 1px solid #cbd5e1;
            padding: 7px 9px;
            text-align: right;
            font-size: 11px;
        }

        th {
            background-color: #ecfdf5;
            color: #1a4d2e;
            font-weight: bold;
        }

        .step-num {
            display: inline-block;
            background-color: #0d9488;
            color: #ffffff;
            font-weight: bold;
            padding: 1px 7px;
            border-radius: 4px;
            margin-left: 5px;
        }

        .footer-note {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #cbd5e1;
            font-size: 10px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="cover-header">
        <div class="cover-title">دليل استخدام نظام المشرفين والصلاحيات — منصة ورتّل</div>
        <div class="cover-sub">مرجع إداري عملي لتنظيم الأقسام، قوالب الأدوار، وتفعيل حسابات فريق الإشراف بأمان كامل • تاريخ الإصدار: {{ $generatedAt }}</div>
    </div>

    <div class="gold-bar"></div>

    <h2>1. مقدمة سريعة: الفرق بين القسم وقالب الدور والتخصيص الفردي</h2>

    <table>
        <thead>
            <tr>
                <th style="width: 24%;">المفهوم</th>
                <th style="width: 44%;">وظيفته في لوحة التحكم</th>
                <th style="width: 32%;">هل يمنح صلاحيات مباشرة؟</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>القسم / الفريق</strong></td>
                <td>تنظيم إداري لتجميع المشرفين حسب تخصصهم (مثل: إشراف المعلمين، الإشراف المالي) وتعيين مدير مباشر للقسم.</td>
                <td>لا يمنح صلاحيات بمفرده، بل ينظم الهيكل الإداري ويسهّل ترشيح القوالب المناسبة.</td>
            </tr>
            <tr>
                <td><strong>قالب الدور</strong></td>
                <td>مجموعة صلاحيات جاهزة ومحددة بدقة على الوحدات والإجراءات (عرض، تعديل، اعتماد، تصدير...) يمكن إسنادها لأي عدد من المشرفين.</td>
                <td>نعم — يطبّق تلقائياً على جميع المشرفين المرتبطين بهذا القالب.</td>
            </tr>
            <tr>
                <td><strong>التخصيص الفردي (الاستثناءات)</strong></td>
                <td>تعديل دقيق لمشرف محدد فقط عبر «سماح إضافي (Allow)» أو «منع صريح (Deny)» أو إخفاء حقول حساسة إضافية.</td>
                <td>نعم — ينطبق على هذا المشرف وحده دون التأثير على زملائه في نفس القالب.</td>
            </tr>
        </tbody>
    </table>

    <h2>2. مثال عملي متكامل من ورتّل (خطوة بخطوة)</h2>

    <div class="example-box">
        <p style="margin: 0 0 8px 0;"><strong>السيناريو:</strong> تريد تعيين المشرف <strong>«أحمد»</strong> لمراجعة طلبات المعلمين الجدد واعتمادهم أو رفضهم، دون أن يطّلع على السحوبات المالية أو أرصدة المعلمين.</p>

        <p style="margin: 6px 0;"><span class="step-num">1</span> <strong>إنشاء القسم:</strong> من تبويب «الأقسام والفرق»، أضف قسماً باسم <strong>«إشراف المعلمين»</strong> وحدد مدير القسم.</p>

        <p style="margin: 6px 0;"><span class="step-num">2</span> <strong>إنشاء قالب الدور:</strong> من تبويب «قوالب الأدوار والصلاحيات»، أنشئ قالباً باسم <strong>«مراجع طلبات المعلمين»</strong> واربطه بقسم «إشراف المعلمين». فعّل صلاحيات: <em>المعلمون (عرض، اعتماد/قبول، رفض)</em> و<em>لوحة التحكم (عرض)</em>، وحدد إخفاء الحقول الحساسة: <em>الأرصدة والمحافظ</em> و<em>المستحقات والسحوبات</em>.</p>

        <p style="margin: 6px 0;"><span class="step-num">3</span> <strong>إضافة المشرف «أحمد»:</strong> من تبويب «المشرفون»، اضغط «إضافة مشرف جديد»، أدخل اسم وبريد أحمد، اختر قسم «إشراف المعلمين» (سيظهر قالب «مراجع طلبات المعلمين» تلقائياً في الأعلى مع إمكانية اختيار أي قالب عام آخر)، ثم راجع «معاينة الصلاحيات الفعلية» قبل الحفظ.</p>

        <p style="margin: 6px 0 0 0;"><span class="step-num">4</span> <strong>اختيار طريقة التفعيل:</strong></p>
        <ul style="margin: 4px 0 0 0; padding-right: 20px;">
            <li><strong>رابط التفعيل الآمن (موصى به):</strong> ينشئ الحساب بحالة «بانتظار التفعيل» ويولّد رابطاً مشفراً صالحاً 48 ساعة يُرسل بالبريد ويمكنك نسخه وإرساله عبر واتساب ليختار أحمد كلمة مروره بنفسه.</li>
            <li><strong>التفعيل الفوري بكلمة مرور:</strong> تعيّن كلمة المرور مباشرة ويصبح حساب أحمد نشطاً وجاهزاً لتسجيل الدخول فوراً.</li>
        </ul>
    </div>

    <h2>3. قواعد الصلاحيات والأمان والفرق بين الأرشفة والحذف النهائي</h2>

    <div class="card-box">
        <ul style="margin: 0; padding-right: 18px;">
            <li><strong>المنع الافتراضي (Default-Deny):</strong> أي صلاحية غير ممنوحة صراحةً تكون ممنوعة تلقائياً، بينما يحتفظ مالك المنصة (<code>admin</code>) بكامل الصلاحيات دوماً.</li>
            <li><strong>تعدد الأدوار:</strong> يمكن إسناد أكثر من قالب دور لنفس المشرف فتُدمج صلاحياتها تلقائياً لتغطية مهامه.</li>
            <li><strong>قاعدة المنع الصريح (Deny Wins):</strong> إذا منح قالب الدور صلاحية معينة (مثل الحذف) وأضفت استثناء «منع صريح (Deny)» للمشرف، فإن المنع يغلب السماح دائماً.</li>
            <li><strong>إخفاء البيانات الحساسة (الأكثر تقييداً يغلب):</strong> تُجمع الحقول المخفية من جميع أدوار المشرف ومن إعداده الفردي معاً.</li>
            <li><strong>الإيقاف الفوري للجلسة:</strong> عند تغيير حالة مشرف نشط إلى «موقوف» أو «مؤرشف»، تُنهى جلسته تلقائياً في طلبه التالي مباشرة ويُحوّل لصفحة الدخول.</li>
            <li><strong>منع تصعيد الصلاحيات:</strong> لا يمكن لأي مشرف تعديل صلاحياته أو حالته بنفسه، ولا منح أي صلاحية لا يملكها بالفعل.</li>
        </ul>
    </div>

    <div class="warn-box">
        <p style="margin: 0 0 6px 0;"><strong>الفرق بين الأرشفة والحذف النهائي للأقسام وقوالب الأدوار:</strong></p>
        <ul style="margin: 0; padding-right: 18px;">
            <li><strong>الأرشفة (Archive):</strong> تخفي القسم أو القالب من الاستخدام الجديد مع الاحتفاظ بجميع السجلات التاريخية، ويمكن استعادته في أي وقت، وهي متاحة حتى مع وجود مشرفين مرتبطين.</li>
            <li><strong>الحذف النهائي (Permanent Delete):</strong> يزيل القسم أو القالب نهائياً من قاعدة البيانات، وهو <strong>مسموح فقط عندما يكون فارغاً تماماً</strong> (لا يرتبط بأي مشرف أو قالب دور، وليس قالباً أساسياً في النظام).</li>
        </ul>
    </div>

    <h2>4. نطاقات البيانات والحقول الحساسة المعتمدة</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 35%;">نطاقات البيانات المتاحة</th>
                <th style="width: 65%;">الحقول الحساسة القابلة للإخفاء</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    @foreach ($scopes as $scopeLabel)
                        • {{ $scopeLabel }}<br>
                    @endforeach
                </td>
                <td>
                    @foreach ($sensitiveFields as $fieldLabel)
                        • {{ $fieldLabel }}<br>
                    @endforeach
                </td>
            </tr>
        </tbody>
    </table>

    <div class="footer-note">
        منصة ورتّل — نظام إدارة المشرفين والصلاحيات (المرحلة الأولى) • وثيقة إرشادية داخلية للإدارة
    </div>
</body>

</html>

