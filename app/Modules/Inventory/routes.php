<?php

use App\Modules\Inventory\Http\Controllers\InventoryItemController;
use App\Modules\Inventory\Http\Controllers\InventoryReportController;
use App\Modules\Inventory\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa.admin'])->prefix('inventory')->name('inventory.')->group(function () {
    Route::controller(StockController::class)->prefix('items/{item}')->name('items.')->group(function () {
        Route::get('stock-in', 'stockInForm')->name('stock-in');
        Route::post('stock-in', 'stockIn')->name('stock-in.store');
        Route::get('stock-out', 'stockOutForm')->name('stock-out');
        Route::post('stock-out', 'stockOut')->name('stock-out.store');
        Route::get('issue', 'issueForm')->name('issue');
        Route::post('issue', 'issue')->name('issue.store');
        Route::get('return', 'returnForm')->name('return');
        Route::post('return', 'returnStock')->name('return.store');
    });
    Route::get('items/{item}/serials', [InventoryReportController::class, 'itemSerials'])->name('items.serials');
    Route::resource('items', InventoryItemController::class);

    Route::get('movements', [InventoryReportController::class, 'movements'])->name('movements.index');
    Route::get('serials', [InventoryReportController::class, 'serials'])->name('serials.index');
    Route::post('serials/{serial}/repair', [StockController::class, 'repair'])->name('serials.repair');
    Route::get('holdings', [InventoryReportController::class, 'holdings'])->name('holdings');
});
