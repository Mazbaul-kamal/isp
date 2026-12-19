<?php

use App\Modules\Collector\Http\Controllers\CollectorController;
use Illuminate\Support\Facades\Route;

// The manifest, service worker and offline page load without a session (browsers fetch them without cookies).
Route::get('collector/manifest.webmanifest', [CollectorController::class, 'manifest'])->name('collector.manifest');
Route::get('collector/sw.js', [CollectorController::class, 'serviceWorker'])->name('collector.sw');
Route::get('collector/offline', [CollectorController::class, 'offline'])->name('collector.offline');

Route::middleware(['auth', '2fa.admin', 'can:payments.collect'])->prefix('collector')->name('collector.')->controller(CollectorController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('dues', 'dues')->name('dues');
    Route::get('subscribers/{subscriber}', 'subscriber')->name('subscriber');
    Route::post('subscribers/{subscriber}/collect', 'collect')->name('collect');
    Route::get('payments/{payment}', 'payment')->name('payment');
    Route::post('payments/{payment}/sms', 'sms')->middleware('throttle:6,1')->name('sms');
    Route::get('collections', 'collections')->name('collections');
    Route::post('submit', 'submit')->name('submit');
});
