<?php

use App\Modules\Technician\Http\Controllers\TechnicianController;
use App\Modules\Technician\Http\Controllers\TechnicianStockController;
use Illuminate\Support\Facades\Route;

// The manifest, service worker and offline page load without a session (browsers fetch them without cookies).
Route::get('technician/manifest.webmanifest', [TechnicianController::class, 'manifest'])->name('technician.manifest');
Route::get('technician/sw.js', [TechnicianController::class, 'serviceWorker'])->name('technician.sw');
Route::get('technician/offline', [TechnicianController::class, 'offline'])->name('technician.offline');

Route::middleware(['auth', '2fa.admin', 'module:support', 'can:tickets.update'])->prefix('technician')->name('technician.')->controller(TechnicianController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('tickets', 'tickets')->name('tickets');
    Route::get('tickets/new', 'createTicket')->name('tickets.create');
    Route::post('tickets', 'storeTicket')->name('tickets.store');
    Route::get('tickets/{ticket}', 'ticket')->name('ticket');
    Route::post('tickets/{ticket}/progress', 'progress')->name('progress');
    Route::get('jobs', 'jobs')->name('jobs');
    Route::get('jobs/{connection}', 'job')->name('job');
    Route::post('jobs/{connection}/install', 'install')->name('install');
    Route::get('outages', 'outages')->name('outages');
});

Route::middleware(['auth', '2fa.admin', 'module:support', 'module:inventory', 'can:tickets.update', 'can:inventory.use'])->prefix('technician')->name('technician.')->controller(TechnicianStockController::class)->group(function () {
    Route::get('stock', 'index')->name('stock');
    Route::get('stock/use', 'installForm')->name('stock.use');
    Route::post('stock/use', 'install')->name('stock.install');
});
