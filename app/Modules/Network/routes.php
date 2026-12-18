<?php

use App\Modules\Network\Http\Controllers\IpPoolController;
use App\Modules\Network\Http\Controllers\NetworkNodeController;
use App\Modules\Network\Http\Controllers\PackageController;
use App\Modules\Network\Http\Controllers\RouterController;
use App\Modules\Network\Http\Controllers\ZoneController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa.admin'])->group(function () {
    Route::post('routers/{router}/test', [RouterController::class, 'test'])->name('routers.test');
    Route::get('routers/{router}/profiles', [RouterController::class, 'profiles'])->name('routers.profiles');
    Route::post('routers/{router}/import-pools', [RouterController::class, 'importPools'])->name('routers.import-pools');
    Route::resource('routers', RouterController::class);

    Route::post('zones/switch', [ZoneController::class, 'switch'])->name('zones.switch');
    Route::resource('zones', ZoneController::class)->except('show');
    Route::resource('nodes', NetworkNodeController::class)->except('show');

    Route::patch('packages/{package}/toggle', [PackageController::class, 'toggle'])->name('packages.toggle');
    Route::resource('packages', PackageController::class)->except('show');

    Route::resource('pools', IpPoolController::class)->except('show');
});
