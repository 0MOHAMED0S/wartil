<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Dashboard Modules & Independent Actions (Default-Deny Registry)
    |--------------------------------------------------------------------------
    | Single source of truth for all dashboard modules, actions, scopes, and
    | hideable sensitive fields. Any unlisted or ungranted permission defaults
    | to DENY for supervisors. Platform Owners (users.role === 'admin') bypass.
    */
    'modules' => [
        'dashboard' => [
            'label' => 'لوحة التحكم الرئيسية',
            'icon' => 'fa-gauge',
            'actions' => ['view'],
        ],
        'students' => [
            'label' => 'الطلاب',
            'icon' => 'fa-users',
            'actions' => ['view', 'create', 'edit', 'delete', 'assign', 'export'],
        ],
        'teachers' => [
            'label' => 'المعلمون',
            'icon' => 'fa-chalkboard-user',
            'actions' => ['view', 'create', 'edit', 'delete', 'approve', 'reject', 'assign', 'export'],
        ],
        'teacher_categories' => [
            'label' => 'فئات المعلمين',
            'icon' => 'fa-layer-group',
            'actions' => ['view', 'create', 'edit', 'delete'],
        ],
        'tracks' => [
            'label' => 'المسارات',
            'icon' => 'fa-route',
            'actions' => ['view', 'create', 'edit', 'delete', 'assign'],
        ],
        'packages' => [
            'label' => 'الباقات',
            'icon' => 'fa-sack-dollar',
            'actions' => ['view', 'create', 'edit', 'delete'],
        ],
        'subscriptions' => [
            'label' => 'الاشتراكات والطلبات',
            'icon' => 'fa-id-card',
            'actions' => ['view', 'approve', 'reject', 'export'],
        ],
        'withdrawals' => [
            'label' => 'طلبات السحب',
            'icon' => 'fa-money-bill-transfer',
            'actions' => ['view', 'approve', 'reject', 'export'],
        ],
        'bookings' => [
            'label' => 'الحجوزات',
            'icon' => 'fa-calendar-check',
            'actions' => ['view', 'edit', 'cancel', 'assign'],
        ],
        'calls' => [
            'label' => 'المكالمات الفردية',
            'icon' => 'fa-phone',
            'actions' => ['view', 'delete', 'export'],
        ],
        'maqraa' => [
            'label' => 'المقرأة والجلسات الجماعية',
            'icon' => 'fa-video',
            'actions' => ['view', 'create', 'edit', 'delete'],
        ],
        'coupons' => [
            'label' => 'الكوبونات',
            'icon' => 'fa-tags',
            'actions' => ['view', 'create', 'edit', 'delete'],
        ],
        'ads' => [
            'label' => 'الإعلانات',
            'icon' => 'fa-bullhorn',
            'actions' => ['view', 'create', 'edit', 'delete'],
        ],
        'settings' => [
            'label' => 'الإعدادات والدقائق المجانية',
            'icon' => 'fa-sliders',
            'actions' => ['view', 'edit'],
        ],
        'supervisors' => [
            'label' => 'المشرفون والأدوار',
            'icon' => 'fa-user-shield',
            'actions' => [
                'view',
                'create',
                'edit',
                'suspend',
                'archive',
                'manage_departments',
                'manage_roles',
                'assign_work',
                'view_audit',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Action Labels
    |--------------------------------------------------------------------------
    */
    'action_labels' => [
        'view' => 'عرض',
        'create' => 'إنشاء',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'approve' => 'اعتماد / قبول',
        'reject' => 'رفض',
        'cancel' => 'إلغاء',
        'assign' => 'إسناد',
        'export' => 'تصدير',
        'suspend' => 'إيقاف / تنشيط',
        'archive' => 'أرشفة',
        'manage_departments' => 'إدارة الأقسام',
        'manage_roles' => 'إدارة الأدوار',
        'assign_work' => 'توزيع المهام',
        'view_audit' => 'سجل التدقيق',
    ],

    /*
    |--------------------------------------------------------------------------
    | Data Visibility Scopes
    |--------------------------------------------------------------------------
    */
    'scopes' => [
        'all' => 'جميع السجلات',
        'department' => 'بيانات القسم / الفريق فقط',
        'assigned' => 'المسند إليه فقط',
        'custom' => 'فئات / دول / مسارات محددة',
    ],

    /*
    |--------------------------------------------------------------------------
    | Hideable Sensitive Fields (Union / Most-Restrictive Wins)
    |--------------------------------------------------------------------------
    */
    'sensitive_fields' => [
        'contact_info' => 'الهاتف والبريد الإلكتروني',
        'documents' => 'المستندات والسيرة الذاتية',
        'balances' => 'الأرصدة والمحافظ',
        'payouts' => 'المستحقات والسحوبات',
        'recordings' => 'التسجيلات الصوتية والمرئية',
        'private_notes' => 'الملاحظات الخاصة',
    ],

    /*
    |--------------------------------------------------------------------------
    | Supervisor Lifecycle Statuses
    |--------------------------------------------------------------------------
    */
    'supervisor_statuses' => [
        'active' => 'نشط',
        'invited' => 'بانتظار التفعيل',
        'suspended' => 'موقوف',
        'archived' => 'مؤرشف',
    ],
];
