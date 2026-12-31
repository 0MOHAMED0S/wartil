<?php

use App\Http\Controllers\Api\Gifts\GiftController;
use App\Http\Controllers\Dashboard\AppVersionController as DashboardAppVersionController;
use App\Http\Controllers\web\Admin\AdminBookingController;
use App\Http\Controllers\web\Admin\AdminCallSessionController;
use App\Http\Controllers\web\Admin\AdsController;
use App\Http\Controllers\web\Admin\AuditLogController;
use App\Http\Controllers\web\Admin\AuthController;
use App\Http\Controllers\web\Admin\ContactSettingController;
use App\Http\Controllers\web\Admin\CountryController;
use App\Http\Controllers\web\Admin\CouponsController;
use App\Http\Controllers\web\Admin\DashboardController;
use App\Http\Controllers\web\Admin\DepartmentController;
use App\Http\Controllers\web\Admin\PackageController;
use App\Http\Controllers\web\Admin\ProfileController;
use App\Http\Controllers\web\Admin\RecitationSessionController;
use App\Http\Controllers\web\Admin\RoleController;
use App\Http\Controllers\web\Admin\SettingController;
use App\Http\Controllers\web\Admin\StudentPerformanceController;
use App\Http\Controllers\web\Admin\StudentsController;
use App\Http\Controllers\web\Admin\SubscriptionsController;
use App\Http\Controllers\web\Admin\SupervisorController;
use App\Http\Controllers\web\Admin\SupervisorInvitationController;
use App\Http\Controllers\web\Admin\TeacherController;
use App\Http\Controllers\web\Admin\TeacherManagementController;
use App\Http\Controllers\web\Admin\TrackController as AdminTrackController;
use App\Http\Controllers\web\Admin\WithdrawalController;
use App\Http\Controllers\web\User\ContactController;
use App\Http\Controllers\web\User\MainController;
use App\Http\Controllers\web\User\TeacherApplicationController;
use Illuminate\Support\Facades\Route;

Route::get('/payment/success', function () {
    return view('payments.success');
})->name('payment.success');

Route::get('/close', function () {
    return view('main.close');
})->name('close.index');

Route::get('/msa', function () {
    return view('dashboard.teachers', [
        'teachers' => \App\Models\Teacher_application::paginate(10),
    ]);
});
Route::get('/teacher', [TeacherApplicationController::class, 'index'])->name('teacher.index');
Route::get('/', [MainController::class, 'index'])->name('welcome');

Route::prefix('admin')->group(function () {

    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('admin.login');

    Route::post('/login', [AuthController::class, 'login'])->name('admin.login.post');

    // Public Supervisor Invitation Activation Flow (Token-Gated)
    Route::get('/supervisors/invite/{token}', [SupervisorInvitationController::class, 'show'])
        ->name('admin.supervisors.invite.show');
    Route::post('/supervisors/invite/{token}', [SupervisorInvitationController::class, 'activate'])
        ->name('admin.supervisors.invite.activate');

    Route::middleware('admin')->group(function () {

        // Dashboard (smart landing redirect / dashboard.view enforced inside DashboardController::index)
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/dashboard/online-teachers', [DashboardController::class, 'onlineTeachers'])
            ->name('admin.dashboard.online-teachers');

        // Self-service account routes (available to all active dashboard users)
        Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');
        Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
        Route::put('/profile/update', [ProfileController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('password.update');
        Route::get('/notifications', [\App\Http\Controllers\web\Admin\AdminNotificationController::class, 'index'])->name('admin.notifications.index');
        Route::get('/notifications/history/{id}', [\App\Http\Controllers\web\Admin\AdminNotificationController::class, 'historyDetails'])->name('admin.notifications.history.details');
        Route::post('/notifications/read-all', [\App\Http\Controllers\web\Admin\AdminNotificationController::class, 'markAllAsRead'])->name('admin.notifications.readAll');
        Route::post('/notifications/{id}/read', [\App\Http\Controllers\web\Admin\AdminNotificationController::class, 'markAsRead'])->name('admin.notifications.read');
        Route::delete('/notifications/{id}', [\App\Http\Controllers\web\Admin\AdminNotificationController::class, 'destroy'])->name('admin.notifications.destroy');
        Route::post('/notifications/broadcast', [\App\Http\Controllers\web\Admin\AdminNotificationController::class, 'broadcast'])
            ->middleware('perm:settings,edit')
            ->name('admin.notifications.broadcast');

        // Maqra'a / Recitations
        Route::get('/recitations/create', [RecitationSessionController::class, 'create'])
            ->middleware('perm:maqraa,view')
            ->name('admin.recitations.create');
        Route::post('/recitations', [RecitationSessionController::class, 'store'])
            ->middleware('perm:maqraa,create')
            ->name('admin.recitations.store');
        Route::put('/recitations/{id}', [RecitationSessionController::class, 'update'])
            ->middleware('perm:maqraa,edit')
            ->name('admin.recitations.update');
        Route::delete('/recitations/{id}', [RecitationSessionController::class, 'destroy'])
            ->middleware('perm:maqraa,delete')
            ->name('admin.recitations.destroy');

        // Settings & Countries
        Route::get('settings/free-minutes', [SettingController::class, 'freeMinutes'])
            ->middleware('perm:settings,view')
            ->name('settings.freeMinutes');
        Route::post('settings/free-minutes', [SettingController::class, 'updateFreeMinutes'])
            ->middleware('perm:settings,edit')
            ->name('settings.updateFreeMinutes');
        Route::post('settings/daily-free-minutes', [SettingController::class, 'updateDailyFreeMinutes'])
            ->middleware('perm:settings,edit')
            ->name('settings.updateDailyFreeMinutes');
        Route::post('settings/toggle-registration', [SettingController::class, 'toggleTeacherRegistration'])
            ->middleware('perm:settings,edit')
            ->name('settings.toggleRegistration');
        Route::put('/settings/contact', [ContactSettingController::class, 'updateContactSettings'])
            ->middleware('perm:settings,edit')
            ->name('settings.contact.update');
        Route::get('/countries', [CountryController::class, 'index'])
            ->middleware('perm:settings,view')
            ->name('countries.index');
        Route::put('/countries/{country}/toggle-status', [CountryController::class, 'toggleStatus'])
            ->middleware('perm:settings,edit')
            ->name('countries.toggle_status');

        // Tracks
        Route::get('/tracks', [AdminTrackController::class, 'index'])->middleware('perm:tracks,view')->name('tracks.index');
        Route::get('/tracks/create', [AdminTrackController::class, 'create'])->middleware('perm:tracks,create')->name('tracks.create');
        Route::post('/tracks', [AdminTrackController::class, 'store'])->middleware('perm:tracks,create')->name('tracks.store');
        Route::get('/tracks/{track}', [AdminTrackController::class, 'show'])->middleware('perm:tracks,view')->name('tracks.show');
        Route::get('/tracks/{track}/edit', [AdminTrackController::class, 'edit'])->middleware('perm:tracks,edit')->name('tracks.edit');
        Route::match(['put', 'patch'], '/tracks/{track}', [AdminTrackController::class, 'update'])->middleware('perm:tracks,edit')->name('tracks.update');
        Route::delete('/tracks/{track}', [AdminTrackController::class, 'destroy'])->middleware('perm:tracks,delete')->name('tracks.destroy');
        Route::put('/teachers/{teacher}/tracks', [AdminTrackController::class, 'updateTeacherTracks'])
            ->middleware('perm:tracks,assign')
            ->name('teachers.tracks.update');

        // Teachers Management & 360° Performance Hub
        Route::get('/teachers-management', [TeacherManagementController::class, 'index'])
            ->middleware('perm:teachers,view')
            ->name('admin.teachers.management');
        Route::get('/teachers-management/export/excel', [TeacherManagementController::class, 'exportExcel'])
            ->middleware('perm:teachers,view')
            ->name('admin.teachers.management.export.excel');
        Route::get('/teachers-management/export/pdf', [TeacherManagementController::class, 'exportPdf'])
            ->middleware('perm:teachers,view')
            ->name('admin.teachers.management.export.pdf');
        Route::get('/teachers-management/{teacher}/ratings', [TeacherManagementController::class, 'ratings'])
            ->middleware('perm:teachers,view')
            ->name('admin.teachers.management.ratings');
        Route::get('/teachers-management/{teacher}/activities', [TeacherManagementController::class, 'activities'])
            ->middleware('perm:teachers,view')
            ->name('admin.teachers.management.activities');
        Route::get('/teachers-management/{teacher}/online-logs', [TeacherManagementController::class, 'onlineLogs'])
            ->middleware('perm:teachers,view')
            ->name('admin.teachers.management.online_logs');
        Route::get('/teachers-management/{teacher}/students', [TeacherManagementController::class, 'students'])
            ->middleware('perm:teachers,view')
            ->name('admin.teachers.management.students');
        Route::get('/teachers-management/{teacher}/financials', [TeacherManagementController::class, 'financials'])
            ->middleware('perm:teachers,view')
            ->name('admin.teachers.management.financials');

        // Teachers & Applications
        Route::get('/teachers', [TeacherController::class, 'index'])->middleware('perm:teachers,view')->name('teachers.index');
        Route::get('/teachers/create', [TeacherController::class, 'create'])->middleware('perm:teachers,create')->name('teachers.create');
        Route::post('/teachers', [TeacherController::class, 'store'])->middleware('perm:teachers,create')->name('teachers.store');
        Route::get('/teachers/{teacher}', [TeacherController::class, 'show'])->middleware('perm:teachers,view')->name('teachers.show');
        Route::get('/teachers/{teacher}/edit', [TeacherController::class, 'edit'])->middleware('perm:teachers,edit')->name('teachers.edit');
        Route::match(['put', 'patch'], '/teachers/{teacher}', [TeacherController::class, 'update'])->middleware('perm:teachers,edit')->name('teachers.update');
        Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy'])->middleware('perm:teachers,delete')->name('teachers.destroy');
        Route::post('/teachers/{id}/update-details', [TeacherController::class, 'updateDetails'])
            ->middleware('perm:teachers,edit')
            ->name('teacher.updateDetails');
        Route::post('/teachers/{id}/approve', [TeacherController::class, 'approve'])
            ->middleware('perm:teachers,approve')
            ->name('teacher.approve');
        Route::post('/teachers/{id}/reject', [TeacherController::class, 'reject'])
            ->middleware('perm:teachers,reject')
            ->name('teacher.reject');
        Route::get('/teachers-export', [TeacherController::class, 'exportCsv'])
            ->middleware('perm:teachers,export')
            ->name('admin.teachers.export');
        Route::get('/teachers-export-pdf', [TeacherController::class, 'exportPdf'])
            ->middleware('perm:teachers,export')
            ->name('admin.teachers.export.pdf');

        // Teacher Categories
        Route::get('/teacher-categories', [\App\Http\Controllers\web\Admin\TeacherCategoryController::class, 'index'])
            ->middleware('perm:teacher_categories,view')
            ->name('teacher-categories.index');
        Route::post('/teacher-categories', [\App\Http\Controllers\web\Admin\TeacherCategoryController::class, 'store'])
            ->middleware('perm:teacher_categories,create')
            ->name('teacher-categories.store');
        Route::match(['put', 'patch'], '/teacher-categories/{teacher_category}', [\App\Http\Controllers\web\Admin\TeacherCategoryController::class, 'update'])
            ->middleware('perm:teacher_categories,edit')
            ->name('teacher-categories.update');
        Route::delete('/teacher-categories/{teacher_category}', [\App\Http\Controllers\web\Admin\TeacherCategoryController::class, 'destroy'])
            ->middleware('perm:teacher_categories,delete')
            ->name('teacher-categories.destroy');

        // Coupons
        Route::get('/coupons', [CouponsController::class, 'index'])->middleware('perm:coupons,view')->name('coupons.index');
        Route::get('/coupons/create', [CouponsController::class, 'create'])->middleware('perm:coupons,create')->name('coupons.create');
        Route::post('/coupons', [CouponsController::class, 'store'])->middleware('perm:coupons,create')->name('coupons.store');
        Route::get('/coupons/{coupon}', [CouponsController::class, 'show'])->middleware('perm:coupons,view')->name('coupons.show');
        Route::get('/coupons/{coupon}/edit', [CouponsController::class, 'edit'])->middleware('perm:coupons,edit')->name('coupons.edit');
        Route::match(['put', 'patch'], '/coupons/{coupon}', [CouponsController::class, 'update'])->middleware('perm:coupons,edit')->name('coupons.update');
        Route::delete('/coupons/{coupon}', [CouponsController::class, 'destroy'])->middleware('perm:coupons,delete')->name('coupons.destroy');

        // Packages
        Route::get('/packages', [PackageController::class, 'index'])->middleware('perm:packages,view')->name('packages.index');
        Route::get('/packages/create', [PackageController::class, 'create'])->middleware('perm:packages,create')->name('packages.create');
        Route::post('/packages', [PackageController::class, 'store'])->middleware('perm:packages,create')->name('packages.store');
        Route::get('/packages/{package}', [PackageController::class, 'show'])->middleware('perm:packages,view')->name('packages.show');
        Route::get('/packages/{package}/edit', [PackageController::class, 'edit'])->middleware('perm:packages,edit')->name('packages.edit');
        Route::match(['put', 'patch'], '/packages/{package}', [PackageController::class, 'update'])->middleware('perm:packages,edit')->name('packages.update');
        Route::delete('/packages/{package}', [PackageController::class, 'destroy'])->middleware('perm:packages,delete')->name('packages.destroy');

        // Ads
        Route::get('/ads', [AdsController::class, 'index'])->middleware('perm:ads,view')->name('ads.index');
        Route::post('/ads', [AdsController::class, 'store'])->middleware('perm:ads,create')->name('ads.store');
        Route::match(['put', 'patch'], '/ads/{ad}', [AdsController::class, 'update'])->middleware('perm:ads,edit')->name('ads.update');
        Route::delete('/ads/{ad}', [AdsController::class, 'destroy'])->middleware('perm:ads,delete')->name('ads.destroy');

        // Students 360° Performance Hub
        Route::get('/students-performance', [StudentPerformanceController::class, 'index'])
            ->middleware('perm:students,view')
            ->name('admin.students.performance');
        Route::get('/students-performance/export/excel', [StudentPerformanceController::class, 'exportExcel'])
            ->middleware('perm:students,view')
            ->name('admin.students.performance.export.excel');
        Route::get('/students-performance/export/pdf', [StudentPerformanceController::class, 'exportPdf'])
            ->middleware('perm:students,view')
            ->name('admin.students.performance.export.pdf');
        Route::get('/students-performance/{student}/activities', [StudentPerformanceController::class, 'activities'])
            ->middleware('perm:students,view')
            ->name('admin.students.performance.activities');
        Route::get('/students-performance/{student}/ratings', [StudentPerformanceController::class, 'ratings'])
            ->middleware('perm:students,view')
            ->name('admin.students.performance.ratings');
        Route::get('/students-performance/{student}/teachers', [StudentPerformanceController::class, 'teachers'])
            ->middleware('perm:students,view')
            ->name('admin.students.performance.teachers');
        Route::get('/students-performance/{student}/subscriptions', [StudentPerformanceController::class, 'subscriptions'])
            ->middleware('perm:students,view')
            ->name('admin.students.performance.subscriptions');

        // Students
        Route::get('/students', [StudentsController::class, 'index'])
            ->middleware('perm:students,view')
            ->name('admin.students');
        Route::put('/students/{id}', [StudentsController::class, 'update'])
            ->middleware('perm:students,edit')
            ->name('admin.students.update');
        Route::post('/students/gift/{id}', [StudentsController::class, 'giftPackage'])
            ->middleware('perm:students,edit')
            ->name('admin.students.gift');
        Route::get('/students-export', [StudentsController::class, 'exportCsv'])
            ->middleware('perm:students,export')
            ->name('admin.students.export');
        Route::get('/students-export-pdf', [StudentsController::class, 'exportPdf'])
            ->middleware('perm:students,export')
            ->name('admin.students.export.pdf');

        // Subscriptions, Calls, Bookings, Withdrawals
        Route::get('/Subscriptions', [SubscriptionsController::class, 'index'])
            ->middleware('perm:subscriptions,view')
            ->name('admin.subscriptions');
        Route::get('/calls', [AdminCallSessionController::class, 'index'])
            ->middleware('perm:calls,view')
            ->name('calls.index');
        Route::delete('/calls/{call}/recording', [AdminCallSessionController::class, 'destroyRecording'])
            ->middleware('perm:calls,delete')
            ->name('calls.recording.destroy');
        Route::get('/bookings', [AdminBookingController::class, 'index'])
            ->middleware('perm:bookings,view')
            ->name('admin.bookings.index');
        Route::get('/withdrawals', [WithdrawalController::class, 'index'])
            ->middleware('perm:withdrawals,view')
            ->name('admin.withdrawals.index');
        Route::put('/withdrawals/{id}/status', [WithdrawalController::class, 'updateStatus'])
            ->middleware('perm:withdrawals,approve|reject')
            ->name('admin.withdrawals.update_status');

        // Audit Logs (Read-Only Executive Activity Trail)
        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('perm:supervisors,view_audit')
            ->name('admin.audit-logs.index');
        Route::get('/audit-logs/export-csv', [AuditLogController::class, 'exportCsv'])
            ->middleware('perm:supervisors,view_audit')
            ->name('admin.audit-logs.export');

        // Supervisors, Departments & Role Templates
        Route::get('/supervisors', [SupervisorController::class, 'index'])
            ->middleware('perm:supervisors,view')
            ->name('admin.supervisors.index');
        Route::get('/supervisors/guide-pdf', [SupervisorController::class, 'guidePdf'])
            ->middleware('perm:supervisors,view')
            ->name('admin.supervisors.guide-pdf');
        Route::post('/supervisors', [SupervisorController::class, 'store'])
            ->middleware('perm:supervisors,create')
            ->name('admin.supervisors.store');
        Route::post('/supervisors/preview-permissions', [SupervisorController::class, 'previewPermissions'])
            ->middleware('perm:supervisors,view')
            ->name('admin.supervisors.preview-permissions');
        Route::put('/supervisors/{supervisor}', [SupervisorController::class, 'update'])
            ->middleware('perm:supervisors,edit')
            ->name('admin.supervisors.update');
        Route::patch('/supervisors/{supervisor}/status', [SupervisorController::class, 'updateStatus'])
            ->middleware('perm:supervisors,suspend|archive')
            ->name('admin.supervisors.status');
        Route::post('/supervisors/{supervisor}/resend-invite', [SupervisorController::class, 'resendInvitation'])
            ->middleware('perm:supervisors,create|edit')
            ->name('admin.supervisors.resend_invite');
        Route::delete('/supervisors/{supervisor}', [SupervisorController::class, 'destroy'])
            ->middleware('perm:supervisors,archive')
            ->name('admin.supervisors.destroy');

        Route::post('/departments', [DepartmentController::class, 'store'])
            ->middleware('perm:supervisors,manage_departments')
            ->name('admin.departments.store');
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])
            ->middleware('perm:supervisors,manage_departments')
            ->name('admin.departments.update');
        Route::patch('/departments/{department}/status', [DepartmentController::class, 'toggleStatus'])
            ->middleware('perm:supervisors,manage_departments')
            ->name('admin.departments.status');
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])
            ->middleware('perm:supervisors,manage_departments')
            ->name('admin.departments.destroy');

        Route::post('/roles', [RoleController::class, 'store'])
            ->middleware('perm:supervisors,manage_roles')
            ->name('admin.roles.store');
        Route::put('/roles/{role}', [RoleController::class, 'update'])
            ->middleware('perm:supervisors,manage_roles')
            ->name('admin.roles.update');
        Route::post('/roles/{role}/duplicate', [RoleController::class, 'duplicate'])
            ->middleware('perm:supervisors,manage_roles')
            ->name('admin.roles.duplicate');
        Route::patch('/roles/{role}/status', [RoleController::class, 'toggleStatus'])
            ->middleware('perm:supervisors,manage_roles')
            ->name('admin.roles.status');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])
            ->middleware('perm:supervisors,manage_roles')
            ->name('admin.roles.destroy');
    });
});

Route::prefix('dashboard')->middleware('admin')->group(function () {
    Route::get('/app-versions', [DashboardAppVersionController::class, 'index'])
        ->middleware('perm:settings,view')
        ->name('dashboard.app-versions.index');
    Route::put('/app-versions/{appVersion}', [DashboardAppVersionController::class, 'update'])
        ->middleware('perm:settings,edit')
        ->name('dashboard.app-versions.update');
});

Route::post('/teacher-apply', [TeacherApplicationController::class, 'store'])
    ->name('teacher.apply');

Route::post('/contact-us', [ContactController::class, 'sendEmail'])->name('contact.send');

Route::match(['get', 'post'], '/gifts/payment/response', [GiftController::class, 'handleResponse'])->name('web.gifts.payment.response');
Route::get('/gifts/card/{code}', [GiftController::class, 'showGiftCard'])->name('web.gifts.card.show');

Route::view('/policies', 'policies')->name('policies');
