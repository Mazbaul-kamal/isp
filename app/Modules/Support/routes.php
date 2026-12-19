<?php

use App\Modules\Support\Http\Controllers\OutageController;
use App\Modules\Support\Http\Controllers\TicketCategoryController;
use App\Modules\Support\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa.admin'])->group(function () {
    Route::get('tickets/{ticket}/assign', [TicketController::class, 'assignForm'])->name('tickets.assign.form');
    Route::post('tickets/{ticket}/assign', [TicketController::class, 'assign'])->name('tickets.assign');
    Route::post('tickets/{ticket}/progress', [TicketController::class, 'progress'])->name('tickets.progress');
    Route::get('tickets/{ticket}/media/{media}', [TicketController::class, 'media'])->name('tickets.media');
    Route::resource('tickets', TicketController::class);

    Route::resource('ticket-categories', TicketCategoryController::class)->except('show');

    Route::get('outages/{outage}/resolve', [OutageController::class, 'resolveForm'])->name('outages.resolve.form');
    Route::post('outages/{outage}/resolve', [OutageController::class, 'resolve'])->name('outages.resolve');
    Route::resource('outages', OutageController::class)->only(['index', 'create', 'store']);
});
