<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BudgetController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

/*
| Loaded from web.php under /api/v1. The only client is the first-party SPA on the
| same origin, so the API relies on the session cookie and CSRF protection of the
| "web" middleware group instead of issuing tokens to JavaScript.
*/

Route::middleware('throttle:auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

Route::middleware(['auth', 'auth.session', 'throttle:api'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);

    Route::get('user', [ProfileController::class, 'show']);
    Route::put('user', [ProfileController::class, 'update']);
    Route::put('user/password', [ProfileController::class, 'updatePassword']);

    Route::get('transactions/export', [TransactionController::class, 'export']);
    Route::apiResource('transactions', TransactionController::class);
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('budgets', BudgetController::class);

    Route::get('dashboard', DashboardController::class);
    Route::get('reports/monthly', [ReportController::class, 'monthly']);
    Route::get('reports/yearly', [ReportController::class, 'yearly']);
});
