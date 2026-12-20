<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class SupervisorDefaultsSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            [
                'name' => 'الإشراف العام / الإداري',
                'slug' => 'general-admin',
                'description' => 'الإشراف الإداري الشامل ومتابعة سير العمل العام في المنصة.',
            ],
            [
                'name' => 'إشراف المعلمين / العلمي',
                'slug' => 'teachers-academic',
                'description' => 'متابعة طلبات المعلمين والمسارات العلمية وجودة الإقراء.',
            ],
            [
                'name' => 'إشراف الطلاب / التشغيل',
                'slug' => 'students-operations',
                'description' => 'متابعة حسابات الطلاب والحجوزات والمقرأة اليومية.',
            ],
            [
                'name' => 'الإشراف المالي',
                'slug' => 'financial-supervision',
                'description' => 'مراجعة الاشتراكات والباقات وطلبات السحب والمستحقات.',
            ],
            [
                'name' => 'الدعم والجودة',
                'slug' => 'support-quality',
                'description' => 'متابعة تذاكر الدعم وجودة الجلسات وتجربة المستخدمين.',
            ],
        ];

        foreach ($departments as $department) {
            Department::firstOrCreate(
                ['slug' => $department['slug']],
                [
                    'name' => $department['name'],
                    'description' => $department['description'],
                    'status' => 'active',
                ]
            );
        }
    }
}

