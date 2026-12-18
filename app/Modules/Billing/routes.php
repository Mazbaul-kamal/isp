<?php

use App\Modules\Billing\Http\Controllers\BillingRunController;
use App\Modules\Billing\Http\Controllers\ChargeController;
use App\Modules\Billing\Http\Controllers\InvoiceController;
use App\Modules\Billing\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa.admin'])->group(function () {
    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    Route::get('invoices/{invoice}/void', [InvoiceController::class, 'voidForm'])->name('invoices.void.form');
    Route::post('invoices/{invoice}/void', [InvoiceController::class, 'void'])->name('invoices.void');
    Route::post('subscribers/{subscriber}/invoices', [InvoiceController::class, 'generate'])->name('invoices.generate');

    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('subscribers/{subscriber}/payments/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('subscribers/{subscriber}/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('payments/{payment}/void', [PaymentController::class, 'voidForm'])->name('payments.void.form');
    Route::post('payments/{payment}/void', [PaymentController::class, 'void'])->name('payments.void');

    Route::get('subscribers/{subscriber}/charges/create', [ChargeController::class, 'create'])->name('charges.create');
    Route::post('subscribers/{subscriber}/charges', [ChargeController::class, 'store'])->name('charges.store');
    Route::delete('charges/{charge}', [ChargeController::class, 'destroy'])->name('charges.destroy');

    Route::get('billing/runs', [BillingRunController::class, 'index'])->name('billing-runs.index');
    Route::post('billing/runs', [BillingRunController::class, 'store'])->name('billing-runs.store');
});
