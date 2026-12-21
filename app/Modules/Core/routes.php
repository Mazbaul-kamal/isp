<?php

use App\Modules\Core\Http\Controllers\AboutController;
use App\Modules\Core\Http\Controllers\AuditLogController;
use App\Modules\Core\Http\Controllers\DashboardController;
use App\Modules\Core\Http\Controllers\GeoController;
use App\Modules\Core\Http\Controllers\NotificationController;
use App\Modules\Core\Http\Controllers\PreferenceController;
use App\Modules\Core\Http\Controllers\ProfileController;
use App\Modules\Core\Http\Controllers\RoleController;
use App\Modules\Core\Http\Controllers\SearchController;
use App\Modules\Core\Http\Controllers\SettingController;
use App\Modules\Core\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('locale/{locale}', [PreferenceController::class, 'locale'])->name('locale.update');

Route::middleware(['auth', '2fa.admin'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('dashboard/metrics', [DashboardController::class, 'metrics'])->name('dashboard.metrics');
    Route::post('theme', [PreferenceController::class, 'theme'])->name('theme.update');
    Route::get('search', SearchController::class)->name('search');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('profile/security', [ProfileController::class, 'security'])->name('profile.security');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    Route::post('users/bulk', [UserController::class, 'bulk'])->name('users.bulk');
    Route::patch('users/{user}/status', [UserController::class, 'status'])->name('users.status');
    Route::patch('users/{user}/reset-2fa', [UserController::class, 'resetTwoFactor'])->name('users.reset-2fa');
    Route::patch('users/{id}/restore', [UserController::class, 'restore'])->whereNumber('id')->name('users.restore');
    Route::resource('users', UserController::class)->except('show');

    Route::resource('roles', RoleController::class)->except('show');

    Route::get('settings/{group?}', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings/{group}', [SettingController::class, 'update'])->name('settings.update');
    Route::delete('settings/logo/{variant}', [SettingController::class, 'removeLogo'])->name('settings.logo.remove');
    Route::post('settings/sms/test', [SettingController::class, 'testSms'])->middleware('throttle:10,1')->name('settings.sms.test');

    Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit.index');
    Route::get('audit-log/{activity}', [AuditLogController::class, 'show'])->name('audit.show');

    Route::get('about', AboutController::class)->name('about');

    Route::prefix('geo')->name('geo.')->group(function () {
        Route::get('divisions', [GeoController::class, 'divisions'])->name('divisions');
        Route::get('divisions/{division}/districts', [GeoController::class, 'districts'])->name('districts');
        Route::get('districts/{district}/upazilas', [GeoController::class, 'upazilas'])->name('upazilas');
    });
});
