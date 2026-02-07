<?php

use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;
use Shared\Events\OrderCreatedEvent;


Route::prefix('orders')->group(function () {
    Route::get('/', [OrderController::class, 'index']);
    Route::post('/', [OrderController::class, 'store']);
    Route::get('/{id}', [OrderController::class, 'show']);
    Route::put('/{id}', [OrderController::class, 'update']);
    Route::delete('/{id}', [OrderController::class, 'destroy']);
    Route::post('/{id}/confirm', [OrderController::class, 'confirm']);
});

Route::get('/test-shared', function () {
    $event = new OrderCreatedEvent(
        orderId: 1,
        userId: 1,
        orderNumber: 'ORD-123',
        total: 99.99,
        createdAt: now()->toIso8601String()
    );

    return response()->json([
        'success' => true,
        'event' => $event->toArray()
    ]);
});