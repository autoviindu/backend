<?php

use App\Http\Controllers\API\V1\UserTestDriveRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\V1\AuthController;
use App\Http\Controllers\API\V1\HomeCarController;
use App\Http\Controllers\Api\V1\FilterController;
use App\Http\Controllers\Api\V1\BlogController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\API\V1\AdminCarController; // Updated namespace
use App\Http\Controllers\API\V1\PremiumFeatureController;

Route::prefix('v1')->group(function () {
    // --- User Profile (uses JWT) ---
    Route::middleware(['jwt.auth'])->get('/user', [AuthController::class, 'me'])->name('user.profile');

    // --- Admin/SuperAdmin Users List (JWT + abilities) ---
    
    Route::middleware(['jwt.auth', 'ability:view'])->group(function () {
        Route::get('/getAdminCarList', [AdminCarController::class, 'index']);
        Route::get('/users', [UserController::class, 'index']);
    });

    // --- Premium Features (JWT + abilities) ---


    Route::middleware(['jwt.auth'])->group(function () {
        Route::post('/test-drive-requests', [UserTestDriveRequest::class, 'store']);
        Route::get('/test-drive-requests', [UserTestDriveRequest::class, 'index']);
        Route::get('/admin/test-drive-requests', [UserTestDriveRequest::class, 'adminIndex']);
        Route::apiResource('premium-features', PremiumFeatureController::class);


        Route::middleware(['admin.super'])->group(function () {
            Route::put('/test-drive-requests/{id}/status', [UserTestDriveRequest::class, 'updateStatus']);

            Route::put('/users/{id}', [UserController::class, 'update']);
            Route::post('/users', [UserController::class, 'store']);
            Route::delete('/users/{id}', [UserController::class, 'destroy']);
        });

        Route::middleware(['admin.super'])->group(function () {
            Route::get('/2fa-users', [UserController::class, 'getAdminUsers']);
            Route::post('/2fa/generate/{userId}', [UserController::class, 'generateNew']);
            Route::put('/2fa/update/{userId}', [UserController::class, 'updateStatus']);
        });
    });

    // --- Auth ---
    Route::post('/login', [AuthController::class, 'loginUser'])
        ->middleware('throttle:login')
        ->name('login');

    Route::post('/register', [AuthController::class, 'registerUsers'])
        ->middleware('throttle:register')
        ->name('register');

    Route::post('/login/2fa', [AuthController::class, 'loginUser2fa'])
        ->middleware('throttle:login2fa')
        ->name('login.2fa');
    Route::get('/home-data', [HomeCarController::class, 'homePageData'])->name('home.data');
    Route::get('/new-car/{brand}/{model}', [FilterController::class, 'fetchNewCarDetails'])->name('fetchCar.data');
    Route::post('/compare-cars', [FilterController::class, 'postCarComparison'])->name('fetchCar.comparison');
    Route::get('/getCarList', [FilterController::class, 'getCarList'])->name('fetchCar.list');
    Route::get('/blog/{slug}', [BlogController::class, 'getBlog'])->name('blog.get');
    Route::get('/cars', [FilterController::class, 'GetFilteredCarsDetails']);
});