<?php

use App\Modules\Reports\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa.admin', 'can:reports.view'])->prefix('reports')->name('reports.')->controller(ReportController::class)->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::get('{report}', 'show')->name('show');
});
