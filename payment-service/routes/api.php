<?php

use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('payments')->group(function () {
    Route::get('/', [PaymentController::class, 'index']);
    Route::post('/', [PaymentController::class, 'store']);
    Route::get('/{id}', [PaymentController::class, 'show']);
    Route::get('/check-order/{orderId}', [PaymentController::class, 'checkOrderPayments']);
    Route::get('/check-successful/{orderId}', [PaymentController::class, 'checkSuccessfulPayments']);
    Route::get('/gateways/available', [PaymentController::class, 'availableGateways']);
});
