<?php

use App\Domains\Inventory\Http\Controllers\ProductController;
use App\Domains\Orders\Http\Controllers\OrderController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/register', [RegisterController::class, 'store']);
    Route::post('/auth/login', [LoginController::class, 'store']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [LoginController::class, 'destroy']);

        Route::apiResource('orders', OrderController::class)->only(['index', 'store', 'show', 'update']);

        Route::get('/products', [ProductController::class, 'index']);
        Route::post('/products', [ProductController::class, 'store']);
        Route::get('/products/{product}', [ProductController::class, 'show']);
    });
});
