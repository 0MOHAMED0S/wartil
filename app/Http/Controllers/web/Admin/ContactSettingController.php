<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Contact\UpdateContactSettingsRequest;
use App\Models\ContactSetting;
use App\Services\AuditLogService;

class ContactSettingController extends Controller
{
    public function updateContactSettings(UpdateContactSettingsRequest $request)
    {
        // Use firstOrCreate to ensure a record exists
        $setting = ContactSetting::firstOrCreate([], [
            'email' => 'info@wartil.com',
            'phone' => '201110562097',
        ]);

        $oldSnapshot = [
            'email' => $setting->email,
            'phone' => $setting->phone,
        ];

        $setting->update($request->validated());

        AuditLogService::record(
            'settings',
            'update',
            'تحديث قنوات الدعم والتواصل الرسمية',
            $setting,
            'قنوات الدعم والتواصل',
            $oldSnapshot,
            [
                'email' => $setting->email,
                'phone' => $setting->phone,
            ],
            $request->user()
        );

        return redirect()->back()->with('success', 'تم تحديث معلومات التواصل بنجاح');
    }
}
