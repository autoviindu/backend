<?php

use App\Http\Controllers\API\V1\UserTestDriveRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\V1\AuthController;
use App\Http\Controllers\API\V1\HomeCarController;
use App\Http\Controllers\API\V1\FilterController;
use App\Http\Controllers\API\V1\BlogController;
use App\Http\Controllers\API\V1\CategoryController;
use App\Http\Controllers\API\V1\BlogTagController;
use App\Http\Controllers\API\V1\UserController;
use App\Http\Controllers\API\V1\AdminCarController; // Updated namespace
use App\Http\Controllers\API\V1\PremiumFeatureController;
use App\Http\Controllers\API\V1\HeroSectionController;
use App\Http\Controllers\Admin\HeroSectionController as AdminHeroSectionController;
use App\Http\Controllers\API\V1\UsedCarController;
use App\Http\Controllers\Admin\UsedCarController as AdminUsedCarController;
use App\Http\Controllers\API\V1\BrandController;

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
        Route::get('/admin/cars/for-blogs', [AdminCarController::class, 'getCarsForBlog']);
        Route::get('/admin/cars', [AdminCarController::class, 'index']);
        Route::post('/admin/cars', [AdminCarController::class, 'store']);
        Route::put('/admin/cars/{id}', [AdminCarController::class, 'update']);
        Route::delete('/admin/cars/{id}', [AdminCarController::class, 'destroy']);
        Route::get('/admin/cars/{id}', [AdminCarController::class, 'show']);

        // Blog admin routes
        Route::prefix('admin/blogs')->group(function () {
            Route::get('/', [BlogController::class, 'index']);
            Route::post('/', [BlogController::class, 'store']);
            Route::get('/filter-options', [BlogController::class, 'getFilterOptions']);
            Route::post('/bulk-action', [BlogController::class, 'bulkAction']);
            Route::get('/{id}', [BlogController::class, 'show']);
            Route::put('/{id}', [BlogController::class, 'update']);
            Route::delete('/{id}', [BlogController::class, 'destroy']);
        });

        // Category admin routes
        Route::prefix('admin/categories')->group(function () {
            Route::get('/', [CategoryController::class, 'index']);
            Route::post('/', [CategoryController::class, 'store']);
            Route::post('/bulk-action', [CategoryController::class, 'bulkAction']);
            Route::post('/reorder', [CategoryController::class, 'reorder']);
            Route::get('/{id}', [CategoryController::class, 'show']);
            Route::put('/{id}', [CategoryController::class, 'update']);
            Route::delete('/{id}', [CategoryController::class, 'destroy']);
        });

        // Blog tag admin routes
        Route::prefix('admin/blog-tags')->group(function () {
            Route::get('/', [BlogTagController::class, 'index']);
            Route::post('/', [BlogTagController::class, 'store']);
            Route::post('/bulk-action', [BlogTagController::class, 'bulkAction']);
            Route::get('/{id}', [BlogTagController::class, 'show']);
            Route::put('/{id}', [BlogTagController::class, 'update']);
            Route::delete('/{id}', [BlogTagController::class, 'destroy']);
        });

        // Hero sections admin routes
        Route::prefix('admin/hero-sections')->group(function () {
            Route::get('/', [AdminHeroSectionController::class, 'index']);
            Route::post('/', [AdminHeroSectionController::class, 'store']);
            Route::post('/bulk-action', [AdminHeroSectionController::class, 'bulkAction']);
            Route::post('/reorder', [AdminHeroSectionController::class, 'reorder']);
            Route::get('/{heroSection}', [AdminHeroSectionController::class, 'show']);
            Route::put('/{heroSection}', [AdminHeroSectionController::class, 'update']);
            Route::delete('/{heroSection}', [AdminHeroSectionController::class, 'destroy']);
        });

        // Used cars admin routes
        Route::prefix('admin/used-cars')->group(function () {
            Route::get('/', [AdminUsedCarController::class, 'index']);
            Route::post('/', [AdminUsedCarController::class, 'store']);
            Route::get('/stats', [AdminUsedCarController::class, 'stats']);
            Route::post('/bulk-action', [AdminUsedCarController::class, 'bulkAction']);
            Route::get('/{id}', [AdminUsedCarController::class, 'show']);
            Route::put('/{id}', [AdminUsedCarController::class, 'update']);
            Route::delete('/{id}', [AdminUsedCarController::class, 'destroy']);
            Route::put('/{id}/status', [AdminUsedCarController::class, 'updateStatus']);
        });

        // Brand admin routes
        Route::prefix('admin/brands')->group(function () {
            Route::get('/', [BrandController::class, 'index']);
            Route::post('/', [BrandController::class, 'store']);
            Route::get('/with-car-counts', [BrandController::class, 'withCarCounts']);
            Route::get('/{brand}', [BrandController::class, 'show']);
            Route::put('/{brand}', [BrandController::class, 'update']);
            Route::delete('/{brand}', [BrandController::class, 'destroy']);
            Route::put('/{brand}/toggle-status', [BrandController::class, 'toggleStatus']);
        });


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
    Route::get('/new-car/{brand}/{model}/blogs', [FilterController::class, 'getCarBlogs'])->name('fetchCar.blogs');
    Route::post('/compare-cars', [FilterController::class, 'postCarComparison'])->name('fetchCar.comparison');
    Route::get('/getCarList', [FilterController::class, 'getCarList'])->name('fetchCar.list');
    Route::get('/blog/{slug}', [BlogController::class, 'getBlog'])->name('blog.get');
    
    // Public blog API routes (no authentication required)
    Route::get('/blogs', [BlogController::class, 'publicIndex'])->name('blogs.public');
    Route::get('/categories', [CategoryController::class, 'publicIndex'])->name('categories.public');
    Route::get('/tags', [BlogTagController::class, 'publicIndex'])->name('tags.public');
    
    // Cars API endpoints - moved to v1 prefix to match frontend
    Route::get('/cars', [FilterController::class, 'GetFilteredCarsDetails']);
    
    // Filter options endpoints needed by frontend (public access for filtering)
    Route::get('/admin/brands', [AdminCarController::class, 'getBrands']);
    Route::get('/admin/body-types', [AdminCarController::class, 'getBodyTypes']);
    Route::get('/admin/models', [AdminCarController::class, 'getModels']);
    Route::get('/admin/fuel-types', [AdminCarController::class, 'getFuelTypes']);
    Route::get('/admin/years', [AdminCarController::class, 'getYears']);
    Route::get('/admin/features', [AdminCarController::class, 'getFeatures']);
    
    // Hero sections API endpoints (public access for frontend)
    Route::get('/hero-sections', [HeroSectionController::class, 'index']);
    Route::get('/hero-sections/{heroSection}', [HeroSectionController::class, 'show']);
    
    // Used cars API endpoints (public access)
    Route::prefix('used-cars')->group(function () {
        Route::get('/', [UsedCarController::class, 'index']);
        Route::get('/featured', [UsedCarController::class, 'featured']);
        Route::get('/latest', [UsedCarController::class, 'latest']);
        Route::get('/filters', [UsedCarController::class, 'filters']);
        Route::get('/stats', [UsedCarController::class, 'stats']);
        Route::get('/search', [UsedCarController::class, 'search']);
        Route::get('/{slug}', [UsedCarController::class, 'show']);
        Route::get('/{slug}/similar', [UsedCarController::class, 'similar']);
        Route::post('/{slug}/inquire', [UsedCarController::class, 'inquire']);
    });
});