<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\TenantController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\OrderItemController;

Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::apiResource('tenants', TenantController::class);
});


Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::apiResource('users', UserController::class);
});


Route::post('/login', [AuthController::class, 'login']);

Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::apiResource('products', ProductController::class);
});

Route::middleware(['auth:sanctum', 'tenant'])
    ->prefix('customer')
    ->group(function () {
        Route::get('/', [CustomerController::class, 'index']);
        Route::get('/{customer}', [CustomerController::class, 'show']);
        Route::put('/{customer}', [CustomerController::class, 'update']);
        Route::delete('/{customer}', [CustomerController::class, 'destroy']);
    });
Route::post('/customer/login', [CustomerController::class, 'login']);
Route::post('/customer/registration', [CustomerController::class, 'register']);

Route::middleware(['auth:sanctum', 'tenant'])
    ->prefix('orders')
    ->group(function () {
        Route::get('/', [OrderController::class, 'index']);
        Route::post('/', [OrderController::class, 'store']);
        Route::get('{id}', [OrderController::class, 'show']);
        Route::put('{id}', [OrderController::class, 'update']);
        Route::delete('{id}', [OrderController::class, 'destroy']);
    });


Route::middleware(['auth:sanctum', 'tenant'])
    ->prefix('orders/{order}')
    ->group(function () {
        Route::get('items', [OrderItemController::class, 'index']);
        Route::post('items', [OrderItemController::class, 'store']);
        Route::put('items/{item}', [OrderItemController::class, 'update']);
        Route::delete('items/{item}', [OrderItemController::class, 'destroy']);
    });

Route::middleware(['auth:sanctum', 'tenant'])
    ->prefix('reports')
    ->group(function () {
        Route::get('/daily-sales', [ReportController::class, 'dailySales']);
        Route::get('/top-products', [ReportController::class, 'topSellingProducts']);
        Route::get('/low-stock', [ReportController::class, 'lowStock']);
    });
