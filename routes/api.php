<?php

use App\Http\Controllers\API\V1\UserTestDriveRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\V1\AuthController;
use App\Http\Controllers\API\V1\HomeCarController;
use App\Http\Controllers\API\V1\FilterController;
use App\Http\Controllers\API\V1\BlogController;
use App\Http\Controllers\API\V1\UserController;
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
        Route::get('/admin/powertrains', [AdminCarController::class, 'getPowertrains']);
        Route::post('/admin/cars', [AdminCarController::class, 'store']);
        Route::put('/admin/cars/{id}', [AdminCarController::class, 'update']);
        Route::delete('/admin/cars/{id}', [AdminCarController::class, 'destroy']);
        Route::get('/admin/cars/{id}', [AdminCarController::class, 'show']);


        Route::middleware(['admin.super'])->group(function () {
            Route::put('/test-drive-requests/{id}/status', [UserTestDriveRequest::class, 'updateStatus']);

            Route::put('/users/{id}', [UserController::class, 'update']);
            Route::post('/users', [UserController::class, 'store']);
            Route::delete('/users/{id}', [UserController::class, 'destroy']);

            // Car management routes

            // Body type management routes
            Route::post('/admin/body-types', [AdminCarController::class, 'storeBodyType']);

            // Brand management routes
            Route::post('/admin/brands', [AdminCarController::class, 'storeBrand']);
            Route::put('/admin/brands/{id}', [AdminCarController::class, 'updateBrand']);
            Route::delete('/admin/brands/{id}', [AdminCarController::class, 'deleteBrand']);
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

    // Real-time validation endpoints
    Route::post('/auth/check-email', [AuthController::class, 'checkEmail']);
    Route::post('/auth/check-username', [AuthController::class, 'checkUsername']);
    
    // Debug endpoint (remove in production)
    Route::get('/debug/users', [AuthController::class, 'debugUsers']);

    // Email verification endpoints
    Route::post('/auth/verify-email', [AuthController::class, 'verifyEmail']);
    Route::post('/auth/resend-verification', [AuthController::class, 'resendVerification']);
    Route::get('/home-data', [HomeCarController::class, 'homePageData'])->name('home.data');
    Route::get('/new-car/{brand}/{model}', [FilterController::class, 'fetchNewCarDetails'])->name('fetchCar.data');
    Route::post('/compare-cars', [FilterController::class, 'postCarComparison'])->name('fetchCar.comparison');
    Route::get('/getCarList', [FilterController::class, 'getCarList'])->name('fetchCar.list');
    Route::get('/blog/{slug}', [BlogController::class, 'getBlog'])->name('blog.get');
    // Cars API endpoints - moved to v1 prefix to match frontend
    Route::get('/cars', [FilterController::class, 'GetFilteredCarsDetails']);
    
    // Filter options endpoints needed by frontend (public access for filtering)
    Route::get('/admin/brands', [AdminCarController::class, 'getBrands']);
    Route::get('/admin/body-types', [AdminCarController::class, 'getBodyTypes']);
    Route::get('/admin/models', [AdminCarController::class, 'getModels']);
    Route::get('/admin/fuel-types', [AdminCarController::class, 'getFuelTypes']);
    Route::get('/admin/features', [AdminCarController::class, 'getFeatures']);
});