<?php

use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['idempotency'])->group(function () {
    Route::post('/orders', [OrderController::class, 'store']);
    Route::post('/orders/{id}/payment', [PaymentController::class, 'store']);
});

Route::get('/orders/{id}', [OrderController::class, 'show']);
Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel']);