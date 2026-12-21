@extends('dashboard.layouts.master')

@section('title')
    <div class="d-flex align-items-center gap-2">
        <span class="fw-bold fs-5" style="color: #1a4d2e;">صلاحية غير متوفرة</span>
    </div>
@endsection

@section('content')
    <div class="container-fluid py-5 px-3 px-md-4">
        <div class="mx-auto bg-white rounded-4 shadow-sm border p-4 p-md-5 text-center"
            style="max-width: 580px; border-color: #e2e8f0 !important;">
            <div class="mx-auto mb-4 d-flex align-items-center justify-content-center rounded-circle"
                style="width: 84px; height: 84px; background: linear-gradient(135deg, #fff1f2 0%, #ffe4e6 100%); color: #e11d48;">
                <i class="fa-solid fa-shield-halved fs-1"></i>
            </div>

            <span class="badge rounded-pill px-3 py-2 mb-3 fw-bold"
                style="background: #fff1f2; color: #be123c; border: 1px solid #fecdd3;">
                خطأ 403 — الوصول غير مصرح به
            </span>

            <h3 class="fw-bold mb-2" style="color: #1a4d2e;">عذراً، لا تملك صلاحية الوصول إلى هذه الصفحة</h3>
            <p class="text-muted mb-4" style="line-height: 1.8;">
                حسابك الإشرافي الحالي لا يتضمن صلاحية
                @if (! empty($actionLabel) && ! empty($moduleLabel))
                    <strong class="text-dark">«{{ $actionLabel }} — {{ $moduleLabel }}»</strong>.
                @else
                    <strong class="text-dark">تنفيذ هذا الإجراء</strong>.
                @endif
                إذا كنت بحاجة إلى هذه الصلاحية، يرجى التواصل مع مالك المنصة أو مدير القسم.
            </p>

            <div class="d-flex flex-wrap justify-content-center gap-2">
                @if (! empty($fallbackRoute) && Route::has($fallbackRoute))
                    <a href="{{ route($fallbackRoute) }}" class="btn text-white fw-bold px-4 py-2 rounded-3"
                        style="background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 100%);">
                        <i class="fa-solid fa-arrow-right ms-1"></i>
                        العودة إلى القسم المصرح به
                    </a>
                @endif

                <a href="{{ route('profile') }}" class="btn btn-light border fw-bold px-4 py-2 rounded-3 text-secondary">
                    <i class="fa-solid fa-user-gear ms-1"></i>
                    الملف الشخصي
                </a>
            </div>
        </div>
    </div>
@endsection

