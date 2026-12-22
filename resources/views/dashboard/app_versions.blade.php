@extends('dashboard.layouts.master')

@section('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        :root {
            --wartil-deep: #1a4d2e;
            --wartil-teal: #0d9488;
            --wartil-emerald: #2d8a74;
            --wartil-gold: #d4a753;
            --wartil-surface: #f8fafc;
            --wartil-card: #ffffff;
            --wartil-text: #0f172a;
            --wartil-muted: #64748b;
            --wartil-border: #e2e8f0;
        }

        .app-versions-page {
            max-width: 1360px;
            margin: 0 auto;
            padding: 18px 10px 48px;
        }

        /* Executive Header Banner */
        .exec-version-hero {
            background: linear-gradient(135deg, var(--wartil-deep) 0%, var(--wartil-emerald) 60%, var(--wartil-teal) 100%);
            border-radius: 22px;
            padding: 26px 28px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
            margin-bottom: 20px;
            box-shadow: 0 16px 34px -14px rgba(26, 77, 46, 0.38);
        }
        .exec-version-hero::after {
            content: '';
            position: absolute;
            top: -55px;
            left: -55px;
            width: 240px;
            height: 240px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(212, 167, 83, 0.28) 0%, rgba(212, 167, 83, 0) 70%);
            pointer-events: none;
        }
        .exec-version-hero h2 {
            font-size: 1.45rem;
            font-weight: 800;
            margin: 0 0 6px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .exec-version-hero p {
            margin: 0;
            font-size: 0.92rem;
            color: rgba(255, 255, 255, 0.88);
        }
        .endpoint-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #ffffff;
            border-radius: 999px;
            padding: 7px 14px;
            font-size: 0.78rem;
            font-weight: 700;
            direction: ltr;
        }

        /* Prominent Amber Safety Alert */
        .safety-amber-alert {
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            border: 1.5px solid #f59e0b;
            border-right: 6px solid #d97706;
            border-radius: 16px;
            padding: 16px 20px;
            margin-bottom: 24px;
            display: flex;
            align-items: flex-start;
            gap: 14px;
            box-shadow: 0 8px 20px -14px rgba(217, 119, 6, 0.4);
        }
        .safety-amber-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: rgba(245, 158, 11, 0.18);
            color: #b45309;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
        .safety-amber-title {
            font-weight: 800;
            color: #92400e;
            font-size: 0.95rem;
            margin-bottom: 3px;
        }
        .safety-amber-text {
            color: #78350f;
            font-size: 0.88rem;
            line-height: 1.6;
            margin: 0;
            font-weight: 600;
        }

        /* Platform Cards */
        .platform-card {
            background: var(--wartil-card);
            border: 1.5px solid var(--wartil-border);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 26px -16px rgba(15, 23, 42, 0.12);
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .platform-card:hover {
            box-shadow: 0 16px 32px -16px rgba(15, 23, 42, 0.18);
        }
        .platform-card.is-recently-updated {
            border-color: var(--wartil-teal);
            box-shadow: 0 0 0 4px rgba(13, 148, 136, 0.14);
        }

        .platform-card-header {
            padding: 18px 22px;
            border-bottom: 1px solid var(--wartil-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .platform-card-header.theme-teacher {
            background: linear-gradient(135deg, #ecfdf5 0%, #f0fdfa 100%);
        }
        .platform-card-header.theme-student {
            background: linear-gradient(135deg, #f0fdfa 0%, #fefce8 100%);
        }

        .platform-identity {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .platform-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.45rem;
            flex-shrink: 0;
        }
        .platform-icon-android {
            background: #dcfce7;
            color: #15803d;
        }
        .platform-icon-ios {
            background: #e2e8f0;
            color: #0f172a;
        }
        .platform-card-title {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--wartil-text);
        }
        .platform-card-sub {
            font-size: 0.76rem;
            color: var(--wartil-muted);
            font-weight: 600;
        }

        .status-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 800;
        }
        .status-chip-426-on {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        .status-chip-426-off {
            background: #f0fdfa;
            color: var(--wartil-deep);
            border: 1px solid #99f6e4;
        }

        .platform-card-body {
            padding: 20px 22px 22px;
            flex-grow: 1;
        }

        .version-field-label {
            font-size: 0.82rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
        }
        .version-input {
            border-radius: 11px;
            border: 1.5px solid #cbd5e1;
            padding: 9px 12px;
            font-size: 0.88rem;
            background: #ffffff;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .version-input:focus {
            border-color: var(--wartil-teal);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.14);
            outline: none;
        }
        .version-input:disabled {
            background: #f1f5f9;
            color: #475569;
            cursor: not-allowed;
        }

        /* 426 Toggle Panel */
        .enforce-426-panel {
            background: #f8fafc;
            border: 1.5px solid var(--wartil-border);
            border-radius: 14px;
            padding: 13px 15px;
            margin-top: 14px;
            margin-bottom: 16px;
            transition: background 0.2s ease, border-color 0.2s ease;
        }
        .enforce-426-panel.is-enabled {
            background: #fff7ed;
            border-color: #fdba74;
        }
        .enforce-426-panel .form-check-input {
            width: 2.6rem;
            height: 1.35rem;
            cursor: pointer;
        }
        .enforce-426-panel .form-check-input:checked {
            background-color: #dc2626;
            border-color: #dc2626;
        }

        .btn-save-version {
            background: linear-gradient(135deg, var(--wartil-deep) 0%, var(--wartil-teal) 100%);
            color: #ffffff;
            border: none;
            border-radius: 12px;
            padding: 11px 18px;
            font-weight: 800;
            font-size: 0.9rem;
            width: 100%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: 0 8px 18px -10px rgba(26, 77, 46, 0.45);
        }
        .btn-save-version:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 12px 22px -10px rgba(13, 148, 136, 0.55);
            color: #ffffff;
        }
        .btn-save-version:disabled {
            opacity: 0.65;
            cursor: not-allowed;
            transform: none;
        }

        .card-meta-footer {
            padding: 12px 22px;
            background: var(--wartil-surface);
            border-top: 1px solid var(--wartil-border);
            font-size: 0.76rem;
            color: var(--wartil-muted);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }
    </style>
@endsection

@section('title')
    <h4 class="m-0 fw-bold">إصدارات التطبيقات والتحديث الإجباري</h4>
@endsection

@section('content')
<div class="container-fluid">
    <div class="app-versions-page">

        {{-- SweetAlert Flash Notifications --}}
        @if(session('success'))
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'تم الحفظ بنجاح',
                        text: @json(session('success')),
                        showConfirmButton: false,
                        timer: 4500
                    });
                });
            </script>
        @endif
        @if($errors->any())
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: 'خطأ في البيانات',
                        text: @json($errors->first()),
                        showConfirmButton: false,
                        timer: 5500
                    });
                });
            </script>
        @endif

        {{-- Executive Hero --}}
        <div class="exec-version-hero">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h2>
                        <i class="fa-solid fa-mobile-screen-button"></i>
                        إدارة إصدارات التطبيقات (Force / Optional Update)
                    </h2>
                    <p>
                        تحكّم فوري ومُخزّن مؤقتاً (Cached) في الحد الأدنى للإصدار والتحديثات الاختيارية وحظر النسخ القديمة (HTTP 426) لتطبيقي المعلم والطالب.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <span class="endpoint-pill">
                        <i class="fa-solid fa-bolt" style="color: var(--wartil-gold);"></i>
                        GET /api/v1/app-version
                    </span>
                    @if(! $canEdit)
                        <span class="badge bg-warning text-dark rounded-pill px-3 py-2 fw-bold">
                            <i class="fa-solid fa-eye me-1"></i> وضع القراءة فقط
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Prominent Amber Safety Alert --}}
        <div class="safety-amber-alert" role="alert">
            <div class="safety-amber-icon">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <div class="safety-amber-title">إرشاد أمان إلزامي قبل رفع رقم الإصدار</div>
                <p class="safety-amber-text">
                    تنبيه مهم: لا ترفع رقم min_build_number لأي منصة إلا بعد التأكد أن النسخة الجديدة أصبحت متاحة فعلياً (Live / Ready for Sale) على المتجر الخاص بها.
                </p>
            </div>
        </div>

        {{-- 2x2 Responsive Grid of the 4 Platform Cards --}}
        <div class="row g-4">
            @foreach($versions as $version)
                @php
                    $isTeacher = $version->app_type === 'teacher';
                    $isAndroid = $version->platform === 'android';
                    $isRecentlyUpdated = (int) session('updated_version_id') === (int) $version->id;
                    $cardTitle = ($isTeacher ? 'تطبيق المعلم' : 'تطبيق الطالب') . ' — ' . ($isAndroid ? 'Android' : 'iOS');
                    $cacheKeyLabel = "app_version:{$version->app_type}:{$version->platform}";
                @endphp

                <div class="col-xl-6 col-12">
                    <div class="platform-card {{ $isRecentlyUpdated ? 'is-recently-updated' : '' }}" data-card-id="{{ $version->id }}">
                        <div class="platform-card-header {{ $isTeacher ? 'theme-teacher' : 'theme-student' }}">
                            <div class="platform-identity">
                                <div class="platform-icon-box {{ $isAndroid ? 'platform-icon-android' : 'platform-icon-ios' }}">
                                    <i class="fa-brands {{ $isAndroid ? 'fa-android' : 'fa-apple' }}"></i>
                                </div>
                                <div>
                                    <h3 class="platform-card-title">{{ $cardTitle }}</h3>
                                    <div class="platform-card-sub" dir="ltr" style="text-align: right;">
                                        {{ $cacheKeyLabel }}
                                    </div>
                                </div>
                            </div>

                            <span class="status-chip {{ $version->enforce_http_426 ? 'status-chip-426-on' : 'status-chip-426-off' }}" id="statusChip_{{ $version->id }}">
                                <i class="fa-solid {{ $version->enforce_http_426 ? 'fa-shield-halved' : 'fa-circle-check' }}"></i>
                                <span class="chip-text">
                                    {{ $version->enforce_http_426 ? 'حظر HTTP 426 مفعّل' : 'فحص قياسي (بدون 426)' }}
                                </span>
                            </span>
                        </div>

                        <div class="platform-card-body">
                            <form action="{{ route('dashboard.app-versions.update', $version) }}"
                                  method="POST"
                                  class="app-version-form"
                                  data-platform-label="{{ $cardTitle }}"
                                  data-original-min-build="{{ (int) $version->min_build_number }}"
                                  data-original-enforce="{{ $version->enforce_http_426 ? '1' : '0' }}">
                                @csrf
                                @method('PUT')

                                {{-- Versions & Build Numbers --}}
                                <div class="row g-3 mb-3">
                                    <div class="col-sm-6">
                                        <label class="version-field-label" for="min_version_{{ $version->id }}">
                                            <span>الحد الأدنى للإصدار (min_version) <span class="text-danger">*</span></span>
                                        </label>
                                        <input type="text"
                                               id="min_version_{{ $version->id }}"
                                               name="min_version"
                                               class="form-control version-input"
                                               dir="ltr"
                                               value="{{ $version->min_version }}"
                                               maxlength="30"
                                               required
                                               {{ $canEdit ? '' : 'disabled' }}
                                               placeholder="1.0.0">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="version-field-label" for="min_build_{{ $version->id }}">
                                            <span>الحد الأدنى لرقم البناء (min_build_number) <span class="text-danger">*</span></span>
                                        </label>
                                        <input type="number"
                                               id="min_build_{{ $version->id }}"
                                               name="min_build_number"
                                               class="form-control version-input min-build-input"
                                               dir="ltr"
                                               min="1"
                                               step="1"
                                               value="{{ (int) $version->min_build_number }}"
                                               required
                                               {{ $canEdit ? '' : 'disabled' }}>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="version-field-label" for="latest_version_{{ $version->id }}">
                                            <span>أحدث إصدار (latest_version) <span class="text-danger">*</span></span>
                                        </label>
                                        <input type="text"
                                               id="latest_version_{{ $version->id }}"
                                               name="latest_version"
                                               class="form-control version-input"
                                               dir="ltr"
                                               value="{{ $version->latest_version }}"
                                               maxlength="30"
                                               required
                                               {{ $canEdit ? '' : 'disabled' }}
                                               placeholder="1.0.0">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="version-field-label" for="latest_build_{{ $version->id }}">
                                            <span>أحدث رقم بناء (latest_build_number) <span class="text-danger">*</span></span>
                                        </label>
                                        <input type="number"
                                               id="latest_build_{{ $version->id }}"
                                               name="latest_build_number"
                                               class="form-control version-input latest-build-input"
                                               dir="ltr"
                                               min="1"
                                               step="1"
                                               value="{{ (int) $version->latest_build_number }}"
                                               required
                                               {{ $canEdit ? '' : 'disabled' }}>
                                    </div>
                                </div>

                                {{-- Store URL --}}
                                <div class="mb-3">
                                    <label class="version-field-label" for="store_url_{{ $version->id }}">
                                        <span>رابط المتجر (store_url)</span>
                                        @if($version->store_url)
                                            <a href="{{ $version->store_url }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none small fw-bold" style="color: var(--wartil-teal);">
                                                فتح المتجر <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i>
                                            </a>
                                        @endif
                                    </label>
                                    <input type="url"
                                           id="store_url_{{ $version->id }}"
                                           name="store_url"
                                           class="form-control version-input"
                                           dir="ltr"
                                           value="{{ $version->store_url }}"
                                           maxlength="500"
                                           {{ $canEdit ? '' : 'disabled' }}
                                           placeholder="https://...">
                                </div>

                                {{-- Bilingual Titles --}}
                                <div class="row g-3 mb-3">
                                    <div class="col-sm-6">
                                        <label class="version-field-label" for="title_ar_{{ $version->id }}">
                                            <span>العنوان بالعربية (title_ar) <span class="text-danger">*</span></span>
                                        </label>
                                        <input type="text"
                                               id="title_ar_{{ $version->id }}"
                                               name="title_ar"
                                               class="form-control version-input"
                                               value="{{ $version->title_ar }}"
                                               maxlength="150"
                                               required
                                               {{ $canEdit ? '' : 'disabled' }}>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="version-field-label" for="title_en_{{ $version->id }}">
                                            <span>العنوان بالإنجليزية (title_en) <span class="text-danger">*</span></span>
                                        </label>
                                        <input type="text"
                                               id="title_en_{{ $version->id }}"
                                               name="title_en"
                                               class="form-control version-input"
                                               dir="ltr"
                                               value="{{ $version->title_en }}"
                                               maxlength="150"
                                               required
                                               {{ $canEdit ? '' : 'disabled' }}>
                                    </div>
                                </div>

                                {{-- Bilingual Messages --}}
                                <div class="row g-3 mb-2">
                                    <div class="col-sm-6">
                                        <label class="version-field-label" for="message_ar_{{ $version->id }}">
                                            <span>نص الرسالة بالعربية (message_ar) <span class="text-danger">*</span></span>
                                        </label>
                                        <textarea id="message_ar_{{ $version->id }}"
                                                  name="message_ar"
                                                  rows="3"
                                                  class="form-control version-input"
                                                  maxlength="1000"
                                                  required
                                                  {{ $canEdit ? '' : 'disabled' }}>{{ $version->message_ar }}</textarea>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="version-field-label" for="message_en_{{ $version->id }}">
                                            <span>نص الرسالة بالإنجليزية (message_en) <span class="text-danger">*</span></span>
                                        </label>
                                        <textarea id="message_en_{{ $version->id }}"
                                                  name="message_en"
                                                  rows="3"
                                                  class="form-control version-input"
                                                  dir="ltr"
                                                  maxlength="1000"
                                                  required
                                                  {{ $canEdit ? '' : 'disabled' }}>{{ $version->message_en }}</textarea>
                                    </div>
                                </div>

                                {{-- HTTP 426 Toggle Switch --}}
                                <div class="enforce-426-panel {{ $version->enforce_http_426 ? 'is-enabled' : '' }}" id="panel426_{{ $version->id }}">
                                    <div class="d-flex align-items-center justify-content-between gap-3">
                                        <div>
                                            <label class="fw-bold text-dark mb-1 d-block" for="enforce_426_{{ $version->id }}" style="cursor: {{ $canEdit ? 'pointer' : 'default' }};">
                                                تفعيل الحظر الفوري للنسخ القديمة (HTTP 426)
                                            </label>
                                            <div class="small text-muted">
                                                يحظر تلقائياً طلبات API للنسخ التي تحمل رقم بناء أقل من الحد الأدنى وترسل ترويسات الإصدار. النسخ القديمة بدون ترويسات لا تتأثر.
                                            </div>
                                        </div>
                                        <div class="form-check form-switch m-0 flex-shrink-0">
                                            @if($canEdit)
                                                <input type="hidden" name="enforce_http_426" value="0">
                                            @endif
                                            <input class="form-check-input toggle-426-input"
                                                   type="checkbox"
                                                   role="switch"
                                                   id="enforce_426_{{ $version->id }}"
                                                   name="enforce_http_426"
                                                   value="1"
                                                   data-version-id="{{ $version->id }}"
                                                   {{ $version->enforce_http_426 ? 'checked' : '' }}
                                                   {{ $canEdit ? '' : 'disabled' }}>
                                        </div>
                                    </div>
                                </div>

                                @canPerm('settings', 'edit')
                                    <button type="submit" class="btn-save-version">
                                        <i class="fa-solid fa-floppy-disk"></i>
                                        <span>حفظ التعديلات وتحديث الكاش فوراً</span>
                                    </button>
                                @endcanPerm
                            </form>
                        </div>

                        <div class="card-meta-footer">
                            <span>
                                <i class="fa-regular fa-clock me-1"></i>
                                آخر تحديث: {{ $version->updated_at ? $version->updated_at->diffForHumans() : 'الإعداد الافتراضي' }}
                            </span>
                            <span>
                                <i class="fa-solid fa-user-pen me-1"></i>
                                بواسطة: {{ $version->updatedByUser?->name ?? 'الإعداد الافتراضي للنظام' }}
                            </span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Live visual feedback when toggling HTTP 426 switch
    document.querySelectorAll('.toggle-426-input').forEach(function (toggle) {
        toggle.addEventListener('change', function () {
            const id = this.dataset.versionId;
            const panel = document.getElementById('panel426_' + id);
            const chip = document.getElementById('statusChip_' + id);
            if (panel) {
                panel.classList.toggle('is-enabled', this.checked);
            }
            if (chip) {
                chip.classList.toggle('status-chip-426-on', this.checked);
                chip.classList.toggle('status-chip-426-off', !this.checked);
                const icon = chip.querySelector('i');
                const text = chip.querySelector('.chip-text');
                if (icon) icon.className = this.checked ? 'fa-solid fa-shield-halved' : 'fa-solid fa-circle-check';
                if (text) text.textContent = this.checked ? 'حظر HTTP 426 مفعّل' : 'فحص قياسي (بدون 426)';
            }
        });
    });

    // Client-side guardrails + safety confirmation when raising min_build_number or enabling HTTP 426
    document.querySelectorAll('.app-version-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.confirmed === '1') {
                const btn = form.querySelector('.btn-save-version');
                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> جاري الحفظ...';
                }
                return;
            }

            const minBuildInput = form.querySelector('.min-build-input');
            const latestBuildInput = form.querySelector('.latest-build-input');
            const toggle426 = form.querySelector('.toggle-426-input');

            const minBuild = parseInt(minBuildInput?.value || '0', 10);
            const latestBuild = parseInt(latestBuildInput?.value || '0', 10);

            if (latestBuild < minBuild) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'قيم غير متوافقة',
                    text: 'أحدث رقم بناء (latest_build_number) يجب أن يكون أكبر من أو يساوي الحد الأدنى (min_build_number).',
                    confirmButtonColor: '#1a4d2e',
                    confirmButtonText: 'حسناً'
                });
                return;
            }

            const origMinBuild = parseInt(form.dataset.originalMinBuild || '1', 10);
            const origEnforce = form.dataset.originalEnforce === '1';
            const nowEnforce = Boolean(toggle426 && toggle426.checked);
            const raisedMin = minBuild > origMinBuild;
            const enabled426 = !origEnforce && nowEnforce;

            if (raisedMin || enabled426) {
                e.preventDefault();
                const platformLabel = form.dataset.platformLabel || '';
                Swal.fire({
                    icon: 'warning',
                    title: 'تأكيد التحديث الإجباري',
                    html: `أنت على وشك تحديث إعدادات <strong>${platformLabel}</strong> (${raisedMin ? 'رفع min_build_number إلى #' + minBuild : 'تفعيل حظر HTTP 426'}).<br><br>هل تأكدت أن النسخة الجديدة متاحة فعلياً (Live) على المتجر؟`,
                    showCancelButton: true,
                    confirmButtonColor: '#1a4d2e',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'نعم، النسخة متاحة — احفظ الآن',
                    cancelButtonText: 'إلغاء'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        form.dataset.confirmed = '1';
                        form.submit();
                    }
                });
                return;
            }

            const btn = form.querySelector('.btn-save-version');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> جاري الحفظ...';
            }
        });
    });
});
</script>
@endsection

