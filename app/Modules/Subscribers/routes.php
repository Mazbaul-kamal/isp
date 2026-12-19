<?php

use App\Modules\Subscribers\Http\Controllers\ConnectionRequestController;
use App\Modules\Subscribers\Http\Controllers\NetworkSyncLogController;
use App\Modules\Subscribers\Http\Controllers\SubscriberActionController;
use App\Modules\Subscribers\Http\Controllers\SubscriberController;
use App\Modules\Subscribers\Http\Controllers\SubscriberImportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa.admin'])->group(function () {
    Route::get('subscribers/import', [SubscriberImportController::class, 'create'])->name('subscriber-imports.create');
    Route::get('subscribers/import/template', [SubscriberImportController::class, 'template'])->name('subscriber-imports.template');
    Route::post('subscribers/import', [SubscriberImportController::class, 'store'])->name('subscriber-imports.store');
    Route::post('subscribers/import/router', [SubscriberImportController::class, 'router'])->name('subscriber-imports.router');

    Route::post('subscribers/bulk', [SubscriberController::class, 'bulk'])->name('subscribers.bulk');

    Route::prefix('subscribers/{subscriber}')->name('subscribers.')->controller(SubscriberActionController::class)->group(function () {
        Route::get('status', 'statusForm')->name('status.form');
        Route::patch('status', 'status')->name('status');
        Route::get('package', 'packageForm')->name('package.form');
        Route::get('package/quote', 'quote')->name('package.quote');
        Route::post('package', 'package')->name('package');
        Route::get('shift', 'shiftForm')->name('shift.form');
        Route::post('shift', 'shift')->name('shift');
        Route::post('sync', 'sync')->name('sync');
        Route::post('disconnect', 'disconnect')->name('disconnect');
        Route::get('media/{media}', 'media')->name('media');
        Route::delete('media/{media}', 'destroyMedia')->name('media.destroy');
    });

    Route::get('subscribers/lookup', [SubscriberController::class, 'lookup'])->name('subscribers.lookup');
    Route::resource('subscribers', SubscriberController::class);

    Route::post('connections/{connection}/{step}', [ConnectionRequestController::class, 'step'])
        ->whereIn('step', ['survey', 'assign', 'install', 'charge', 'cancel'])->name('connections.step');
    Route::resource('connections', ConnectionRequestController::class);

    Route::get('sync-logs', [NetworkSyncLogController::class, 'index'])->name('sync-logs.index');
    Route::post('sync-logs/retry-failed', [NetworkSyncLogController::class, 'retryFailed'])->name('sync-logs.retry-failed');
    Route::post('sync-logs/{log}/retry', [NetworkSyncLogController::class, 'retry'])->name('sync-logs.retry');
});
