<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeviceCatalogController;
use App\Http\Controllers\PayoutController;
use App\Http\Controllers\TradeInController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/devices', [DeviceCatalogController::class, 'index']);
    Route::get('/devices/{device}', [DeviceCatalogController::class, 'show']);
    Route::get('/devices/{device}/quote', [DeviceCatalogController::class, 'quote']);

    Route::post('/trade-ins', [TradeInController::class, 'store'])->middleware('idempotency');
    Route::get('/trade-ins', [TradeInController::class, 'index']);
    Route::get('/trade-ins/{tradeIn}', [TradeInController::class, 'show']);
    Route::patch('/trade-ins/{tradeIn}/status', [TradeInController::class, 'updateStatus']);
    Route::get('/trade-ins/{tradeIn}/payout', [PayoutController::class, 'show']);
});
