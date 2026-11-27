<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    // A registered tablet, identified by its own key: works with nobody logged in by password.
    Route::middleware('device')->prefix('device')->group(function () {
        Route::get('bootstrap', [DeviceController::class, 'bootstrap']);
        Route::post('sales', [DeviceController::class, 'sales']);
        Route::post('pin-login', [DeviceController::class, 'pinLogin'])->middleware('throttle:10,1');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);

        // Till: every logged-in user
        Route::get('products/catalog', [ProductController::class, 'catalog']);
        Route::get('products/scan', [ProductController::class, 'scan']);
        Route::get('sales', [SaleController::class, 'index']);
        Route::post('sales', [SaleController::class, 'store']);
        Route::get('sales/{sale}', [SaleController::class, 'show'])->whereNumber('sale');

        // Admin modules
        Route::middleware('role:admin')->group(function () {
            Route::get('dashboard', DashboardController::class);
            Route::get('devices', [DeviceController::class, 'index']);
            Route::post('devices/register', [DeviceController::class, 'register']);

            Route::get('products/export', [ProductController::class, 'export']);
            Route::post('products/{product}/stock', [ProductController::class, 'adjustStock']);
            Route::apiResource('products', ProductController::class)->except('show');

            Route::apiResource('categories', CategoryController::class)->except('show');
            Route::apiResource('users', UserController::class)->except('show');

            Route::get('sales/export', [SaleController::class, 'export']);
            Route::get('audit-logs', [AuditLogController::class, 'index']);
        });
    });
});
