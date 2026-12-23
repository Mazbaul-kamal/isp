<?php

use App\Models\User;
use App\Modules\Mobile\Http\Controllers\CustomerController;
use App\Modules\Mobile\Http\Controllers\FieldController;
use App\Modules\Mobile\Http\Controllers\MobileSessionController;
use App\Modules\Mobile\Http\Middleware\MobileSession;
use App\Modules\Mobile\Http\Middleware\OncePerMobileRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    $user = $request->user();
    abort_unless($user instanceof User && $user->isActive(), 403);

    return $user;
})->middleware(['auth:sanctum', MobileSession::class.':legacy']);

Route::prefix('v1')->middleware('throttle:120,1')->group(function (): void {
    Route::prefix('customer')->middleware('module:portal')->group(function (): void {
        Route::post('otp', [MobileSessionController::class, 'send'])->middleware('throttle:10,1');
        Route::post('login', [MobileSessionController::class, 'verify'])->middleware('throttle:8,1');
        Route::middleware(['auth:sanctum', MobileSession::class.':customer'])->group(function (): void {
            Route::delete('session', [MobileSessionController::class, 'logout']);
            Route::post('account/{subscriber}', [MobileSessionController::class, 'switchAccount']);
            Route::controller(CustomerController::class)->group(function (): void {
                Route::get('home', 'home');
                Route::get('invoices', 'invoices');
                Route::get('invoices/{invoice}/pdf', 'pdf');
                Route::get('payments', 'payments');
                Route::post('payments', 'pay')->middleware(OncePerMobileRequest::class);
                Route::put('device', 'device');
                Route::middleware('module:support')->group(function (): void {
                    Route::get('categories', 'categories');
                    Route::get('tickets', 'tickets');
                    Route::post('tickets', 'createTicket')->middleware(OncePerMobileRequest::class);
                    Route::get('tickets/{ticket}', 'ticket');
                    Route::post('tickets/{ticket}/reply', 'reply')->middleware(OncePerMobileRequest::class);
                });
            });
        });
    });
    Route::prefix('field')->group(function (): void {
        Route::post('login', [MobileSessionController::class, 'staff'])->middleware('throttle:5,1');
        Route::middleware('auth:sanctum')->group(function (): void {
            Route::delete('session', [MobileSessionController::class, 'logout'])->middleware(MobileSession::class.':field');
            Route::controller(FieldController::class)->group(function (): void {
                Route::get('home', 'home')->middleware(MobileSession::class.':field');
                Route::middleware(MobileSession::class.':collector')->group(function (): void {
                    Route::get('dues', 'dues');
                    Route::get('receipts', 'receipts');
                    Route::post('collect/{subscriber}', 'collect')->middleware(OncePerMobileRequest::class);
                    Route::post('receipts/{payment}/sms', 'sms')->middleware(OncePerMobileRequest::class);
                    Route::post('submit', 'submit')->middleware(OncePerMobileRequest::class);
                });
                Route::middleware(MobileSession::class.':technician')->group(function (): void {
                    Route::get('tickets', 'tickets');
                    Route::post('tickets/{ticket}/progress', 'progress');
                });
            });
        });
    });
});
