<?php

use App\Modules\Portal\Http\Controllers\PackageRequestController;
use App\Modules\Portal\Http\Controllers\PortalAuthController;
use App\Modules\Portal\Http\Controllers\PortalBillingController;
use App\Modules\Portal\Http\Controllers\PortalController;
use App\Modules\Portal\Http\Controllers\PortalPackageController;
use App\Modules\Portal\Http\Controllers\PortalTicketController;
use Illuminate\Support\Facades\Route;

// Office: package requests from customers.
Route::middleware(['auth', '2fa.admin'])->group(function () {
    Route::get('package-requests', [PackageRequestController::class, 'index'])->name('package-requests.index');
    Route::post('package-requests/{packageRequest}/approve', [PackageRequestController::class, 'approve'])->name('package-requests.approve');
    Route::get('package-requests/{packageRequest}/reject', [PackageRequestController::class, 'rejectForm'])->name('package-requests.reject.form');
    Route::post('package-requests/{packageRequest}/reject', [PackageRequestController::class, 'reject'])->name('package-requests.reject');
});

Route::prefix('portal')->name('portal.')->group(function () {
    // Browsers fetch these without the session cookie.
    Route::get('manifest.webmanifest', [PortalController::class, 'manifest'])->name('manifest');
    Route::get('sw.js', [PortalController::class, 'serviceWorker'])->name('sw');
    Route::get('offline', [PortalController::class, 'offline'])->name('offline');

    Route::controller(PortalAuthController::class)->group(function () {
        Route::get('login', 'showLogin')->name('login');
        Route::post('login', 'send')->middleware('throttle:10,1')->name('login.send');
        Route::post('demo', 'demo')->middleware('throttle:10,1')->name('demo');
        Route::get('verify', 'showVerify')->name('verify');
        Route::post('verify', 'verify')->middleware('throttle:10,1')->name('verify.check');
        Route::get('accounts', 'accounts')->name('accounts');
        Route::post('accounts/{subscriber}', 'choose')->name('accounts.choose');
        Route::post('logout', 'logout')->name('logout');
    });

    Route::middleware(['auth:subscriber', 'portal.subscriber'])->group(function () {
        Route::get('/', [PortalController::class, 'home'])->name('home');
        Route::get('account', [PortalController::class, 'account'])->name('account');

        Route::get('bills', [PortalBillingController::class, 'invoices'])->name('invoices');
        Route::get('bills/{invoice}', [PortalBillingController::class, 'invoice'])->name('invoices.show');
        Route::get('bills/{invoice}/pdf', [PortalBillingController::class, 'invoicePdf'])->name('invoices.pdf');
        Route::get('payments', [PortalBillingController::class, 'payments'])->name('payments');
        Route::get('pay', [PortalBillingController::class, 'payForm'])->name('pay');
        Route::post('pay', [PortalBillingController::class, 'pay'])->middleware('throttle:10,1')->name('pay.store');

        Route::get('packages', [PortalPackageController::class, 'index'])->name('packages');
        Route::post('packages', [PortalPackageController::class, 'store'])->middleware('throttle:10,1')->name('packages.store');
        Route::post('packages/{packageRequest}/cancel', [PortalPackageController::class, 'cancel'])->name('packages.cancel');

        Route::middleware('module:support')->group(function () {
            Route::get('support', [PortalTicketController::class, 'index'])->name('tickets.index');
            Route::get('support/new', [PortalTicketController::class, 'create'])->name('tickets.create');
            Route::post('support', [PortalTicketController::class, 'store'])->middleware('throttle:10,1')->name('tickets.store');
            Route::get('support/{ticket}', [PortalTicketController::class, 'show'])->name('tickets.show');
            Route::post('support/{ticket}/reply', [PortalTicketController::class, 'reply'])->middleware('throttle:10,1')->name('tickets.reply');
        });
    });
});
