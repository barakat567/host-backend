<?php

use App\Http\Controllers\API\AdminController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\ClientController;
use App\Http\Controllers\API\EmployeeController;
use App\Http\Controllers\API\InvoiceController;
use App\Http\Controllers\API\OrderController;
use App\Http\Controllers\API\ServiceController;
use App\Http\Controllers\API\UnitController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);

// Guest order (via WhatsApp link - no auth needed)
Route::post('/guest/orders', [OrderController::class, 'store']);
Route::get('/guest/units/{unit}', [UnitController::class, 'show']);
Route::get('/services', [ServiceController::class, 'index']);

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Dashboard + Reports (admin sees all, client sees their facility only)
    Route::middleware('role:admin,client')->get('/admin/dashboard', [AdminController::class, 'dashboard']);
    Route::middleware('role:admin,client')->get('/admin/reports',   [AdminController::class, 'reports']);

    // Admin only
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/users', [AdminController::class, 'users']);
        Route::patch('/users/{user}/toggle', [AdminController::class, 'toggleUser']);
        Route::apiResource('clients', ClientController::class);
        Route::patch('/clients/{client}/toggle', [ClientController::class, 'toggleActive']);
        Route::apiResource('employees', EmployeeController::class);
        Route::apiResource('services', ServiceController::class);
        Route::patch('/invoices/{invoice}/pay', [InvoiceController::class, 'markPaid']);
    });

    // Admin + Client
    Route::middleware('role:admin,client')->group(function () {
        Route::apiResource('units', UnitController::class)->except(['show']);
        Route::patch('/units/{unit}/guest', [UnitController::class, 'updateGuest']);
        Route::post('/units/{unit}/activate', [UnitController::class, 'activate']);
        Route::post('/units/{unit}/deactivate', [UnitController::class, 'deactivate']);
        Route::get('/invoices', [InvoiceController::class, 'index']);
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show']);
        Route::get('/client/profile', [ClientController::class, 'myProfile']);
        Route::patch('/client/profile', [ClientController::class, 'updateMyProfile']);
    });

    // Admin + Employee + Client
    Route::middleware('role:admin,employee,client')->group(function () {
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
    });

    // Admin + Employee + Client (for order assignment)
    Route::middleware('role:admin,employee,client')->group(function () {
        Route::get('/employees/available', [EmployeeController::class, 'availableForOrder']);
    });

    // All authenticated users
    Route::apiResource('orders', OrderController::class)->except(['update']);
});
