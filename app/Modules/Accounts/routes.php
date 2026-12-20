<?php

use App\Modules\Accounts\Http\Controllers\AccountsController;
use App\Modules\Accounts\Http\Controllers\PayrollController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa.admin'])->prefix('accounts')->name('accounts.')->group(function () {
    Route::middleware('can:accounts.view')->controller(AccountsController::class)->group(function () {
        Route::get('books', 'books')->name('books');
        Route::get('transactions', 'ledger')->name('ledger');
        Route::get('profit', 'profit')->name('profit');
        Route::middleware('can:accounts.manage')->group(function () {
            Route::get('books/create', 'createBook')->name('books.create');
            Route::get('books/{book}/edit', 'editBook')->name('books.edit');
            Route::put('books/{book}', 'updateBook')->name('books.update');
            Route::post('books', 'storeBook')->name('books.store');
            Route::get('transactions/create', 'createEntry')->name('ledger.create');
            Route::post('transactions', 'storeEntry')->name('ledger.store');
        });
    });
    Route::middleware('can:payroll.view')->controller(PayrollController::class)->group(function () {
        Route::get('employees', 'employees')->name('employees');
        Route::get('payroll', 'payroll')->name('payroll');
        Route::middleware('can:payroll.manage')->group(function () {
            Route::get('employees/create', 'create')->name('employees.create');
            Route::post('employees', 'store')->name('employees.store');
            Route::get('employees/{employee}/edit', 'edit')->name('employees.edit');
            Route::put('employees/{employee}', 'update')->name('employees.update');
            Route::get('employees/{employee}/pay', 'payForm')->name('payroll.create');
            Route::post('employees/{employee}/pay', 'pay')->name('payroll.store');
        });
    });
});
