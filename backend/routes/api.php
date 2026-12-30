<?php

use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\Admin\ItemController as AdminItemController;
use App\Http\Controllers\Api\Admin\LoanController as AdminLoanController;
use App\Http\Controllers\Api\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\GoogleAuthController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\SettingController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'app' => config('app.name'),
    'timezone' => config('app.timezone'),
]));

// Public branding settings
Route::get('/settings/public', [SettingController::class, 'publicSettings']);

// Auth (Public)
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/google/redirect', [GoogleAuthController::class, 'redirect']);
    Route::get('/google/callback', [GoogleAuthController::class, 'callback']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// Catalog (Public)
Route::get('/categories', [CatalogController::class, 'categories']);
Route::get('/items', [CatalogController::class, 'items']);
Route::get('/items/{item}', [CatalogController::class, 'showItem']);

// Member Loans (Authenticated)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/loans', [LoanController::class, 'index']);
    Route::post('/loans', [LoanController::class, 'store']);
    Route::get('/loans/{loan}', [LoanController::class, 'show']);
    Route::post('/loans/{loan}/cancel', [LoanController::class, 'cancel']);
});

// Admin Panel
Route::prefix('admin')->middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index']);

    Route::get('/loans', [AdminLoanController::class, 'index']);
    Route::post('/loans/{loan}/approve', [AdminLoanController::class, 'approve']);
    Route::post('/loans/{loan}/reject', [AdminLoanController::class, 'reject']);
    Route::post('/loans/{loan}/borrow', [AdminLoanController::class, 'borrow']);
    Route::post('/loans/{loan}/return', [AdminLoanController::class, 'returnLoan']);

    Route::get('/items', [AdminItemController::class, 'index']);
    Route::post('/items', [AdminItemController::class, 'store']);
    Route::put('/items/{item}', [AdminItemController::class, 'update']);
    Route::post('/items/{item}', [AdminItemController::class, 'update']);
    Route::delete('/items/{item}', [AdminItemController::class, 'destroy']);

    Route::get('/categories', [AdminCategoryController::class, 'index']);
    Route::post('/categories', [AdminCategoryController::class, 'store']);
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update']);
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy']);

    Route::get('/users', [AdminUserController::class, 'index']);
    Route::patch('/users/{user}', [AdminUserController::class, 'update']);

    Route::get('/settings', [AdminSettingController::class, 'index']);
    Route::post('/settings', [AdminSettingController::class, 'update']);
});
