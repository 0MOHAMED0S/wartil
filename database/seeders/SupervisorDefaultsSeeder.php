<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Role;
use App\Models\RolePermission;
use Illuminate\Database\Seeder;

class SupervisorDefaultsSeeder extends Seeder
{
    /**
     * Production-ready, 100% idempotent Wartil organizational defaults:
     * 6 Departments + 9 ready-to-use Role Templates (all editable/customizable, is_system = false).
     * Safe to run repeatedly in production without duplicating or overwriting admin edits.
     */
    public function run(): void
    {
        $modulesRegistry = (array) config('permissions.modules', []);
        $validSensitiveFields = array_keys((array) config('permissions.sensitive_fields', []));

        // 1. Seed 6 Production Departments
        $departmentsSpec = [
            [
                'slug' => 'general-supervision',
                'name' => 'الإشراف العام والإدارة',
                'description' => 'إدارة العمليات العامة ومتابعة فرق الإشراف وسجل التدقيق.',
            ],
            [
                'slug' => 'teachers-academic',
                'name' => 'إشراف المعلمين والشؤون العلمية',
                'description' => 'مراجعة طلبات المعلمين، إدارة المسارات التعليمية، والمقرأة.',
            ],
            [
                'slug' => 'students-operations',
                'name' => 'إشراف الطلاب والتشغيل',
                'description' => 'متابعة حسابات الطلاب والحجوزات والجلسات اليومية.',
            ],
            [
                'slug' => 'finance-accounting',
                'name' => 'الإشراف المالي والمحاسبة',
                'description' => 'إدارة الاشتراكات، الباقات، ومراجعة واعتماد طلبات السحب.',
            ],
            [
                'slug' => 'support-quality',
                'name' => 'الدعم الفني ومراقبة الجودة',
                'description' => 'متابعة المكالمات والحجوزات وحل مشكلات المستخدمين ومراقبة الجودة.',
            ],
            [
                'slug' => 'marketing-growth',
                'name' => 'التسويق والنمو',
                'description' => 'إدارة الإعلانات، الكوبونات، والباقات الترويجية.',
            ],
        ];

        $departmentsBySlug = [];
        foreach ($departmentsSpec as $deptData) {
            $department = Department::query()
                ->where('slug', $deptData['slug'])
                ->orWhere('name', $deptData['name'])
                ->first();

            if (! $department) {
                $department = Department::create([
                    'name' => $deptData['name'],
                    'slug' => $deptData['slug'],
                    'description' => $deptData['description'],
                    'status' => 'active',
                ]);
            }

            $departmentsBySlug[$deptData['slug']] = $department;
        }

        // 2. Seed 9 Real-World Production Role Templates
        $rolesSpec = [
            [
                'slug' => 'operations-director',
                'name' => 'مدير التشغيل العام',
                'department_slug' => 'general-supervision',
                'description' => 'إشراف تشغيلي شامل على الطلاب والمعلمين والحجوزات والمكالمات والاطلاع على سجل التدقيق.',
                'default_scope' => 'all',
                'hidden_fields' => [],
                'permissions' => [
                    'dashboard' => ['view'],
                    'students' => ['view', 'edit', 'export'],
                    'teachers' => ['view', 'approve', 'reject', 'export'],
                    'bookings' => ['view'],
                    'calls' => ['view'],
                    'subscriptions' => ['view'],
                    'withdrawals' => ['view'],
                    'supervisors' => ['view', 'view_audit'],
                ],
            ],
            [
                'slug' => 'teachers-manager',
                'name' => 'مشرف المعلمين الكامل',
                'department_slug' => 'teachers-academic',
                'description' => 'إدارة شاملة للمعلمين والفئات والمسارات التعليمية وجلسات المقرأة مع إخفاء بيانات السحوبات.',
                'default_scope' => 'all',
                'hidden_fields' => ['payouts'],
                'permissions' => [
                    'dashboard' => ['view'],
                    'teachers' => ['view', 'create', 'edit', 'approve', 'reject', 'export'],
                    'teacher_categories' => ['view', 'create', 'edit'],
                    'tracks' => ['view', 'create', 'edit', 'assign'],
                    'maqraa' => ['view', 'create', 'edit'],
                ],
            ],
            [
                'slug' => 'teachers-reviewer',
                'name' => 'مراجع طلبات المعلمين',
                'department_slug' => 'teachers-academic',
                'description' => 'مراجعة وقبول أو رفض طلبات انضمام المعلمين الجدد مع الاطلاع على المسارات والفئات.',
                'default_scope' => 'all',
                'hidden_fields' => ['balances', 'payouts'],
                'permissions' => [
                    'teachers' => ['view', 'approve', 'reject'],
                    'tracks' => ['view'],
                    'teacher_categories' => ['view'],
                ],
            ],
            [
                'slug' => 'students-coordinator',
                'name' => 'مشرف الطلاب والحجوزات',
                'department_slug' => 'students-operations',
                'description' => 'متابعة وتحديث حسابات الطلاب، إدارة الحجوزات اليومية، المكالمات، والاشتراكات.',
                'default_scope' => 'all',
                'hidden_fields' => ['payouts', 'documents'],
                'permissions' => [
                    'dashboard' => ['view'],
                    'students' => ['view', 'edit', 'export'],
                    'bookings' => ['view'],
                    'calls' => ['view'],
                    'subscriptions' => ['view'],
                ],
            ],
            [
                'slug' => 'students-viewer',
                'name' => 'مشرف متابعة طلاب — عرض فقط',
                'department_slug' => 'students-operations',
                'description' => 'اطلاع آمن للقراءة فقط على الطلاب والحجوزات مع حجب بيانات التواصل والأرصدة.',
                'default_scope' => 'all',
                'hidden_fields' => ['contact_info', 'balances', 'payouts'],
                'permissions' => [
                    'students' => ['view'],
                    'bookings' => ['view'],
                ],
            ],
            [
                'slug' => 'financial-accountant',
                'name' => 'المحاسب المالي',
                'department_slug' => 'finance-accounting',
                'description' => 'مراجعة الاشتراكات، اعتماد ورفض طلبات سحب المعلمين، وإدارة الباقات وكوبونات الخصم.',
                'default_scope' => 'all',
                'hidden_fields' => ['documents', 'recordings'],
                'permissions' => [
                    'dashboard' => ['view'],
                    'subscriptions' => ['view'],
                    'withdrawals' => ['view', 'approve', 'reject'],
                    'packages' => ['view', 'create', 'edit'],
                    'coupons' => ['view', 'create', 'edit'],
                ],
            ],
            [
                'slug' => 'financial-auditor',
                'name' => 'مراجع مالي — عرض وتقارير',
                'department_slug' => 'finance-accounting',
                'description' => 'مراجعة الاشتراكات وطلبات السحب والباقات وسجل التدقيق للقراءة فقط دون تعديل.',
                'default_scope' => 'all',
                'hidden_fields' => ['contact_info', 'documents'],
                'permissions' => [
                    'dashboard' => ['view'],
                    'subscriptions' => ['view'],
                    'withdrawals' => ['view'],
                    'packages' => ['view'],
                    'supervisors' => ['view_audit'],
                ],
            ],
            [
                'slug' => 'quality-support-agent',
                'name' => 'مراقب الجودة والدعم',
                'department_slug' => 'support-quality',
                'description' => 'متابعة جودة الجلسات والحجوزات والمكالمات وحل مشكلات الطلاب والمعلمين.',
                'default_scope' => 'all',
                'hidden_fields' => ['balances', 'payouts', 'documents'],
                'permissions' => [
                    'students' => ['view'],
                    'teachers' => ['view'],
                    'bookings' => ['view'],
                    'calls' => ['view'],
                ],
            ],
            [
                'slug' => 'marketing-specialist',
                'name' => 'مشرف التسويق والباقات',
                'department_slug' => 'marketing-growth',
                'description' => 'إدارة البنرات الإعلانية وكوبونات الخصم وتحديث الباقات الترويجية.',
                'default_scope' => 'all',
                'hidden_fields' => ['contact_info', 'balances', 'payouts', 'documents'],
                'permissions' => [
                    'dashboard' => ['view'],
                    'ads' => ['view', 'create', 'edit', 'delete'],
                    'coupons' => ['view', 'create', 'edit', 'delete'],
                    'packages' => ['view', 'create', 'edit'],
                ],
            ],
        ];

        foreach ($rolesSpec as $roleDef) {
            $department = $departmentsBySlug[$roleDef['department_slug']] ?? null;
            $safeHiddenFields = array_values(array_intersect($roleDef['hidden_fields'], $validSensitiveFields));

            $role = Role::query()
                ->where('slug', $roleDef['slug'])
                ->orWhere('name', $roleDef['name'])
                ->first();

            if (! $role) {
                $role = Role::create([
                    'name' => $roleDef['name'],
                    'slug' => $roleDef['slug'],
                    'description' => $roleDef['description'],
                    'department_id' => $department?->id,
                    'default_scope' => $roleDef['default_scope'],
                    'hidden_fields' => $safeHiddenFields,
                    'status' => 'active',
                    'is_system' => false,
                ]);
            }

            foreach ($roleDef['permissions'] as $module => $actions) {
                $allowedActions = (array) ($modulesRegistry[$module]['actions'] ?? []);
                foreach ($actions as $action) {
                    if (! in_array($action, $allowedActions, true)) {
                        continue;
                    }

                    RolePermission::firstOrCreate(
                        [
                            'role_id' => $role->id,
                            'module' => $module,
                            'action' => $action,
                        ],
                        [
                            'scope' => $roleDef['default_scope'],
                        ]
                    );
                }
            }
        }
    }
}
