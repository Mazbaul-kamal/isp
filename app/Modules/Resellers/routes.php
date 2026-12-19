<?php

use App\Modules\Resellers\Http\Controllers\PanelController;
use App\Modules\Resellers\Http\Controllers\ResellerController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa.admin'])->group(function () {
    Route::get('resellers/{reseller}/recharge', [ResellerController::class, 'rechargeForm'])->name('resellers.recharge.form');
    Route::post('resellers/{reseller}/recharge', [ResellerController::class, 'recharge'])->name('resellers.recharge');
    Route::get('resellers/{reseller}/adjust', [ResellerController::class, 'adjustForm'])->name('resellers.adjust.form');
    Route::post('resellers/{reseller}/adjust', [ResellerController::class, 'adjust'])->name('resellers.adjust');
    Route::get('resellers/{reseller}/prices', [ResellerController::class, 'prices'])->name('resellers.prices');
    Route::put('resellers/{reseller}/prices', [ResellerController::class, 'savePrices'])->name('resellers.prices.update');
    Route::get('resellers/{reseller}/statement.pdf', [ResellerController::class, 'statementPdf'])->name('resellers.statement.pdf');
    Route::resource('resellers', ResellerController::class);
});

Route::middleware(['auth', 'reseller'])->prefix('reseller')->name('reseller.')->group(function () {
    Route::get('/', [PanelController::class, 'home'])->name('home');
    Route::get('subscribers', [PanelController::class, 'subscribers'])->name('subscribers.index');
    Route::get('subscribers/create', [PanelController::class, 'create'])->name('subscribers.create');
    Route::post('subscribers', [PanelController::class, 'store'])->name('subscribers.store');
    Route::get('subscribers/{subscriber}', [PanelController::class, 'show'])->name('subscribers.show');
    Route::get('subscribers/{subscriber}/edit', [PanelController::class, 'edit'])->name('subscribers.edit');
    Route::put('subscribers/{subscriber}', [PanelController::class, 'update'])->name('subscribers.update');
    Route::post('subscribers/{subscriber}/activate', [PanelController::class, 'activate'])->name('subscribers.activate');
    Route::get('subscribers/{subscriber}/renew', [PanelController::class, 'renewForm'])->name('subscribers.renew.form');
    Route::post('subscribers/{subscriber}/renew', [PanelController::class, 'renew'])->name('subscribers.renew');
    Route::get('prices', [PanelController::class, 'prices'])->name('prices');
    Route::get('statement', [PanelController::class, 'statement'])->name('statement');
    Route::get('statement.pdf', [PanelController::class, 'statementPdf'])->name('statement.pdf');
});
