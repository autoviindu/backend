<?php

use App\Http\Controllers\API\V1\UserTestDriveRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cache;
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
use App\Http\Controllers\Admin\ApprovalController;
use App\Http\Controllers\API\V1\UserProfileController;
use App\Http\Controllers\API\V1\DOTM\DotmServiceController;
use App\Http\Controllers\API\V1\DOTM\DotmServiceRequestController;
use App\Http\Controllers\API\V1\DOTM\DotmDocumentController;
use App\Http\Controllers\API\V1\DOTM\DotmAdminController;
use App\Http\Controllers\API\V1\DOTM\DotmMessageController;
use App\Http\Controllers\API\V1\DOTM\DotmNotificationController;
use App\Http\Controllers\API\V1\DOTM\DotmPaymentController;
use App\Http\Controllers\API\V1\SponsoredAdController;
use App\Http\Controllers\API\V1\AccessoryCategoryController;
use App\Http\Controllers\API\V1\AccessoryController;
use App\Http\Controllers\API\V1\CarAccessoryController;
use App\Http\Controllers\API\V1\InsuranceRequestController;
use App\Http\Controllers\API\V1\MaintenanceRequestController;
use App\Http\Controllers\API\V1\OtherServiceRequestController;
use App\Http\Controllers\API\V1\PartsAccessoriesRequestController;
use App\Http\Controllers\API\V1\VehicleController;
use App\Http\Controllers\API\V1\Admin\ServiceRequestAdminController;
use App\Http\Controllers\API\V1\VehicleFinanceRequestController;

Route::prefix('v1')->group(function () {
    // Public brand endpoints (must be first to avoid JWT middleware)
    Route::get('/admin/brands', [BrandController::class, 'index']);
    Route::get('/admin/brands/with-car-counts', [BrandController::class, 'withCarCounts']);
    Route::get('/admin/brands/{brand}', [BrandController::class, 'show']);
    
    // --- User Profile (uses JWT) ---
    Route::middleware(['jwt.auth'])->get('/user', [AuthController::class, 'me'])->name('user.profile');

    // --- Admin/SuperAdmin Users List (JWT + abilities) ---

    Route::middleware(['jwt.auth', 'ability:view'])->group(function () {
        Route::get('/getAdminCarList', [AdminCarController::class, 'index']);
        Route::get('/users', [UserController::class, 'index']);
        
        // Admin Service Requests Management
        Route::prefix('admin/service-requests')->group(function () {
            Route::get('/', [ServiceRequestAdminController::class, 'getAllRequests']);
            Route::get('/stats', [ServiceRequestAdminController::class, 'getStats']);
            Route::get('/{id}', [ServiceRequestAdminController::class, 'show']);
            Route::put('/{id}/status', [ServiceRequestAdminController::class, 'updateStatus']);
            Route::post('/bulk-status', [ServiceRequestAdminController::class, 'bulkUpdateStatus']);
            Route::delete('/{id}', [ServiceRequestAdminController::class, 'delete']);
        });
    });

    // --- Premium Features (JWT + abilities) ---


    Route::middleware(['jwt.auth'])->group(function () {
        // Vehicle Management
        Route::apiResource('vehicles', VehicleController::class)->only(['index', 'store', 'show']);
        
        // Maintenance & Repairs Service Requests
        Route::prefix('maintenance-requests')->group(function () {
            Route::post('/', [MaintenanceRequestController::class, 'store']);
            Route::get('/', [MaintenanceRequestController::class, 'index']);
            Route::get('/{id}', [MaintenanceRequestController::class, 'show']);
        });
        
        // Parts & Accessories Service Requests
        Route::prefix('parts-requests')->group(function () {
            Route::post('/', [PartsAccessoriesRequestController::class, 'store']);
            Route::get('/', [PartsAccessoriesRequestController::class, 'index']);
            Route::get('/{id}', [PartsAccessoriesRequestController::class, 'show']);
        });
        
        // Insurance & Financing Service Requests
        Route::prefix('insurance-requests')->group(function () {
            Route::post('/', [InsuranceRequestController::class, 'store']);
            Route::get('/', [InsuranceRequestController::class, 'index']);
            Route::get('/{id}', [InsuranceRequestController::class, 'show']);
        });
        
        // Other Services Requests
        Route::prefix('other-service-requests')->group(function () {
            Route::post('/', [OtherServiceRequestController::class, 'store']);
            Route::get('/', [OtherServiceRequestController::class, 'index']);
            Route::get('/{id}', [OtherServiceRequestController::class, 'show']);
        });
        
        // Vehicle Finance Requests
        Route::prefix('finance-requests')->group(function () {
            Route::post('/', [VehicleFinanceRequestController::class, 'store']);
            Route::get('/', [VehicleFinanceRequestController::class, 'index']);
            Route::get('/{id}', [VehicleFinanceRequestController::class, 'show']);
        });

        // User Profile Management Routes
        Route::prefix('profile')->group(function () {
            Route::get('/', [UserProfileController::class, 'getProfile']);
            Route::put('/', [UserProfileController::class, 'updateProfile']);
            Route::get('/requests', [UserProfileController::class, 'getUserRequests']);
            Route::get('/requests/{requestId}', [UserProfileController::class, 'getRequestDetail']);
            Route::put('/requests/{requestId}/cancel', [UserProfileController::class, 'cancelRequest']);
            Route::get('/dashboard/stats', [UserProfileController::class, 'getDashboardStats']);
            Route::post('/password/send-otp', [UserProfileController::class, 'sendPasswordChangeOtp']);
            Route::post('/password/change', [UserProfileController::class, 'changePassword']);
            Route::post('/logout', [UserProfileController::class, 'logout']);
            
            // User Notifications
            Route::get('/notifications', [UserProfileController::class, 'getNotifications']);
            Route::get('/notifications/unread-count', [UserProfileController::class, 'getUnreadNotificationCount']);
            Route::post('/notifications/{id}/read', [UserProfileController::class, 'markNotificationAsRead']);
            Route::post('/notifications/mark-all-read', [UserProfileController::class, 'markAllNotificationsAsRead']);
        });

        Route::post('/test-drive-requests', [UserTestDriveRequest::class, 'store']);
        Route::get('/test-drive-requests', [UserTestDriveRequest::class, 'index']);
        Route::get('/admin/test-drive-requests', [UserTestDriveRequest::class, 'adminIndex']);
        Route::apiResource('premium-features', PremiumFeatureController::class);
        Route::get('/admin/powertrains', [AdminCarController::class, 'getPowertrains']);
        Route::get('/admin/powertrain-names', [AdminCarController::class, 'getPowertrainNames']);
        Route::post('/admin/powertrains', [AdminCarController::class, 'storePowertrain']);
        Route::get('/admin/cars/for-blogs', [AdminCarController::class, 'getCarsForBlog']);
        Route::get('/admin/cars', [AdminCarController::class, 'index']);
        Route::post('/admin/cars', [AdminCarController::class, 'store']);
        Route::put('/admin/cars/{id}', [AdminCarController::class, 'update']);
        Route::delete('/admin/cars/{id}', [AdminCarController::class, 'destroy']);
        Route::get('/admin/cars/{id}', [AdminCarController::class, 'show']);
        
        // Chunked upload endpoints
        Route::post('/admin/cars/{id}/images', [AdminCarController::class, 'uploadImages']);
        Route::post('/admin/cars/{id}/content-images', [AdminCarController::class, 'uploadContentImages']);
        Route::post('/admin/cars/{id}/documents', [AdminCarController::class, 'uploadDocuments']);
        Route::post('/admin/cars/{id}/brochure', [AdminCarController::class, 'uploadBrochure']);
        
        // System info endpoint
        Route::get('/admin/system/upload-config', [AdminCarController::class, 'getUploadConfig']);

        // Blog admin routes
        Route::prefix('admin/blogs')->group(function () {
            Route::get('/', [BlogController::class, 'index']);
            Route::post('/', [BlogController::class, 'store']);
            Route::post('/upload-content-image', [BlogController::class, 'uploadContentImage']);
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

        // Used cars admin routes (unified system)
        Route::prefix('admin/used-cars')->group(function () {
            Route::get('/', [AdminUsedCarController::class, 'index']);
            Route::post('/', [AdminUsedCarController::class, 'store']);
            Route::get('/stats', [AdminUsedCarController::class, 'stats']);
            Route::get('/{id}', [AdminUsedCarController::class, 'show']);
            Route::put('/{id}', [AdminUsedCarController::class, 'update']);
            Route::delete('/{id}', [AdminUsedCarController::class, 'destroy']);
            
            // Media management routes
            Route::get('/{id}/media', [AdminUsedCarController::class, 'getMedia']);
            Route::post('/{id}/media', [AdminUsedCarController::class, 'uploadMedia']);
            Route::delete('/{carId}/media/{mediaId}', [AdminUsedCarController::class, 'deleteMedia']);
            Route::post('/{id}/exterior-images', [AdminUsedCarController::class, 'uploadExteriorImages']);
            Route::post('/{id}/interior-images', [AdminUsedCarController::class, 'uploadInteriorImages']);
            Route::post('/{id}/set-cover-image', [AdminUsedCarController::class, 'setCoverImage']);
            Route::post('/{id}/inspection', [AdminUsedCarController::class, 'addInspection']);
            Route::post('/{id}/accident-history', [AdminUsedCarController::class, 'updateAccidentHistory']);
        });

        // Brand admin routes (protected)
        Route::prefix('admin/brands')->group(function () {
            Route::post('/', [BrandController::class, 'store']);
            Route::put('/{brand}', [BrandController::class, 'update']);
            Route::delete('/{brand}', [BrandController::class, 'destroy']);
            Route::put('/{brand}/toggle-status', [BrandController::class, 'toggleStatus']);
        });

        // Accessory Category admin routes
        Route::prefix('admin/accessory-categories')->group(function () {
            Route::get('/', [AccessoryCategoryController::class, 'index']);
            Route::post('/', [AccessoryCategoryController::class, 'store']);
            Route::get('/dropdown', [AccessoryCategoryController::class, 'dropdown']);
            Route::get('/{id}', [AccessoryCategoryController::class, 'show']);
            Route::put('/{id}', [AccessoryCategoryController::class, 'update']);
            Route::delete('/{id}', [AccessoryCategoryController::class, 'destroy']);
        });

        // Accessory admin routes
        Route::prefix('admin/accessories')->group(function () {
            Route::get('/', [AccessoryController::class, 'index']);
            Route::post('/', [AccessoryController::class, 'store']);
            Route::get('/dropdown', [AccessoryController::class, 'dropdown']);
            Route::get('/category/{categoryId}', [AccessoryController::class, 'getByCategory']);
            Route::get('/{id}', [AccessoryController::class, 'show']);
            Route::put('/{id}', [AccessoryController::class, 'update']);
            Route::delete('/{id}', [AccessoryController::class, 'destroy']);
        });

        // Car-Accessory admin routes
        Route::prefix('admin/cars/{carId}/accessories')->group(function () {
            Route::get('/', [CarAccessoryController::class, 'index']);
            Route::post('/', [CarAccessoryController::class, 'store']);
            Route::get('/available', [CarAccessoryController::class, 'available']);
            Route::put('/{accessoryId}', [CarAccessoryController::class, 'update']);
            Route::delete('/{accessoryId}', [CarAccessoryController::class, 'destroy']);
        });

        // Ownership benefits routes
        Route::apiResource('ownership-benefits', \App\Http\Controllers\API\V1\OwnershipBenefitController::class);

        // Car-Ownership Benefit linking routes
        Route::prefix('admin/cars/{carId}/ownership-benefits')->group(function () {
            Route::get('/', [\App\Http\Controllers\API\V1\CarOwnershipBenefitController::class, 'index']);
            Route::post('/', [\App\Http\Controllers\API\V1\CarOwnershipBenefitController::class, 'store']);
            Route::put('/{benefitId}', [\App\Http\Controllers\API\V1\CarOwnershipBenefitController::class, 'update']);
            Route::delete('/{benefitId}', [\App\Http\Controllers\API\V1\CarOwnershipBenefitController::class, 'destroy']);
        });

        // Approval system routes
        Route::prefix('admin/approvals')->group(function () {
            Route::get('/', [ApprovalController::class, 'index']);
            Route::get('/stats', [ApprovalController::class, 'stats']);
            Route::get('/my-requests', [ApprovalController::class, 'myRequests']);
            Route::get('/debug', [ApprovalController::class, 'debug']);
            Route::get('/{id}', [ApprovalController::class, 'show']);
            Route::post('/{id}/approve', [ApprovalController::class, 'approve']);
            Route::post('/{id}/reject', [ApprovalController::class, 'reject']);
            Route::post('/{id}/request-revision', [ApprovalController::class, 'requestRevision']);
            Route::post('/{id}/comments', [ApprovalController::class, 'addComment']);
        });

        // Notification routes - Updated to use UserProfileController
        Route::prefix('admin/notifications')->group(function () {
            Route::get('/', [UserProfileController::class, 'getNotifications']);
            Route::post('/{id}/read', [UserProfileController::class, 'markNotificationAsRead']);
            Route::post('/mark-all-read', [UserProfileController::class, 'markAllNotificationsAsRead']);
            Route::get('/unread-count', [UserProfileController::class, 'getUnreadNotificationCount']);
        });

        
        Route::middleware(['admin.super'])->group(function () {
            Route::put('/test-drive-requests/{id}/status', [UserTestDriveRequest::class, 'updateStatus']);

            Route::put('/users/{id}', [UserController::class, 'update']);
            Route::post('/users', [UserController::class, 'store']);
            Route::delete('/users/{id}', [UserController::class, 'destroy']);

            // Car management routes

            // Body type management routes
            Route::post('/admin/body-types', [AdminCarController::class, 'storeBodyType']);

        });

        Route::middleware(['admin.super'])->group(function () {
            Route::get('/2fa-users', [UserController::class, 'getAdminUsers']);
            Route::post('/2fa/generate/{userId}', [UserController::class, 'generateNew']);
            Route::put('/2fa/update/{userId}', [UserController::class, 'updateStatus']);
        });
    });

    // Test JWT route
    Route::middleware(['jwt.auth'])->get('/test-jwt', function() {
        return response()->json([
            'message' => 'JWT working',
            'user' => auth('api')->user(),
            'user_id' => auth('api')->id()
        ]);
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
    


    // Email verification endpoints
    Route::post('/auth/verify-email', [AuthController::class, 'verifyEmail']);
    Route::post('/auth/resend-verification', [AuthController::class, 'resendVerification'])
        ->middleware('App\Http\Middleware\VerificationRateLimit');
    Route::get('/auth/pending-verification-email', [AuthController::class, 'getPendingVerificationEmail']);
    Route::delete('/auth/pending-verification-email', [AuthController::class, 'clearPendingVerificationEmail']);
    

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
    
    // Public maintenance-related blogs
    Route::get('/maintenance-and-repairs/blogs', [MaintenanceRequestController::class, 'getRelatedBlogs']);
    
    // Cars API endpoints - moved to v1 prefix to match frontend
    Route::get('/cars', [FilterController::class, 'GetFilteredCarsDetails']);
    
    // New Cars Filter Options (with counts specific to new cars)
    Route::get('/new-cars/filter-options', [FilterController::class, 'getNewCarFilterOptions']);
    
    // Used Cars Filter Options (with counts specific to used cars)  
    Route::get('/used-cars/filter-options', [FilterController::class, 'getUsedCarFilterOptions']);
    Route::get('/used-cars/filters', [FilterController::class, 'getUsedCarFilterOptions']); // Alias for frontend compatibility
    
    // Used Cars Filtering API
    Route::get('/used-cars/filtered', [FilterController::class, 'getFilteredUsedCars']);
    Route::get('/used-cars', [FilterController::class, 'getFilteredUsedCars']); // Alias for frontend compatibility
    
    // Filter options endpoints needed by frontend (public access for filtering)
    Route::get('/admin/body-types', [AdminCarController::class, 'getBodyTypes']);
    Route::get('/admin/models', [AdminCarController::class, 'getModels']);
    Route::get('/admin/fuel-types', [AdminCarController::class, 'getFuelTypes']);
    Route::get('/admin/years', [AdminCarController::class, 'getYears']);
    Route::get('/admin/features', [AdminCarController::class, 'getFeatures']);
    
    // Public brand and body type endpoints (for navigation and public use)
    Route::get('/brands', [BrandController::class, 'index']);
    Route::get('/body-types', [AdminCarController::class, 'getBodyTypes']);
    
    // Hero sections API endpoints (public access for frontend)
    Route::get('/hero-sections', [HeroSectionController::class, 'index']);
    Route::get('/hero-sections/{heroSection}', [HeroSectionController::class, 'show']);
    
    // Used cars API endpoints (public access) - unified system
    Route::prefix('used-cars')->group(function () {
        Route::get('/', [UsedCarController::class, 'index']);
        Route::get('/featured', [UsedCarController::class, 'featured']);
        Route::get('/latest', [UsedCarController::class, 'latest']);
        Route::get('/filters', [UsedCarController::class, 'filters']);
        Route::get('/provinces', [UsedCarController::class, 'provinces']);
        Route::get('/stats', [UsedCarController::class, 'stats']);
        Route::get('/search', [UsedCarController::class, 'search']);
        Route::get('/{slug}', [UsedCarController::class, 'show']);
        Route::get('/{slug}/similar', [UsedCarController::class, 'similar']);
        Route::post('/{slug}/inquire', [UsedCarController::class, 'inquire']);
    });

    // Sponsored Ads public API endpoints (no authentication required)
    Route::prefix('ads')->group(function () {
        Route::get('/zone/{zoneSlug}', [SponsoredAdController::class, 'getAdsForZone']);
        Route::post('/track/impression', [SponsoredAdController::class, 'recordImpression']);
        Route::post('/track/click', [SponsoredAdController::class, 'recordClick']);
    });

    // DOTM Services API endpoints
    Route::prefix('dotm')->group(function () {
        // Public endpoints (no authentication required)
        Route::get('/services/public', [DotmServiceController::class, 'getPublicServices']);
        Route::get('/services/categories', [DotmServiceController::class, 'getCategories']);
        Route::get('/services/popular', [DotmServiceController::class, 'getPopularServices']);
        Route::get('/services/search', [DotmServiceController::class, 'searchServices']);
        Route::get('/services/category/{categorySlug}', [DotmServiceController::class, 'getServicesByCategory']);
        Route::get('/services/public/{slug}', [DotmServiceController::class, 'getServiceDetails']);
        
        // Payment callback (public endpoint for payment gateways)
        Route::post('/payment/callback', [DotmPaymentController::class, 'handlePaymentCallback']);

        // Authenticated user endpoints
        Route::middleware(['jwt.auth'])->group(function () {
            // Service request management
            Route::post('/requests', [DotmServiceRequestController::class, 'submitRequest']);
            Route::get('/requests', [DotmServiceRequestController::class, 'getUserRequests']);
            Route::get('/requests/{requestNumber}', [DotmServiceRequestController::class, 'getRequestDetails']);
            
            // Document management
            Route::post('/documents/upload', [DotmDocumentController::class, 'uploadDocuments']);
            Route::get('/documents/{id}/download', [DotmDocumentController::class, 'downloadDocument']);
            Route::delete('/documents/{id}', [DotmDocumentController::class, 'deleteDocument']);
            Route::get('/requests/{requestId}/documents', [DotmDocumentController::class, 'getDocumentStatus']);
            
            // Messaging system
            Route::get('/requests/{requestNumber}/messages', [DotmMessageController::class, 'getMessages']);
            Route::post('/requests/{requestNumber}/messages', [DotmMessageController::class, 'sendMessage']);
            Route::get('/messages/{messageId}/attachments/{attachmentIndex}', [DotmMessageController::class, 'downloadAttachment']);
            
            // Document upload by request number
            Route::get('/requests/{requestNumber}/documents', [DotmDocumentController::class, 'getDocumentsByRequestNumber']);
            Route::post('/requests/{requestNumber}/documents', [DotmDocumentController::class, 'uploadDocumentsByRequestNumber']);
            
            // Notifications
            Route::get('/notifications', [DotmNotificationController::class, 'getUserNotifications']);
            Route::post('/notifications/{id}/read', [DotmNotificationController::class, 'markAsRead']);
            Route::post('/notifications/mark-all-read', [DotmNotificationController::class, 'markAllAsRead']);
            Route::get('/notifications/unread-count', [DotmNotificationController::class, 'getUnreadCount']);
            
            // Payment system
            Route::post('/payments/initiate', [DotmPaymentController::class, 'initiatePayment']);
            Route::get('/payments/{id}/status', [DotmPaymentController::class, 'getPaymentStatus']);
            
            // Document pickup and delivery
            Route::post('/delivery/pickup-request', [DotmPaymentController::class, 'requestDocumentPickup']);
            Route::post('/delivery/delivery-request', [DotmPaymentController::class, 'requestDocumentDelivery']);
        });

        // Cache management routes (superadmin/admin only + IP restricted)
        Route::middleware(['jwt.auth', 'admin.super'])->prefix('admin/system/cache')->group(function () {
            Route::delete('/clear', [\App\Http\Controllers\API\V1\CacheController::class, 'clearAll']);
            Route::delete('/clear/{type}', [\App\Http\Controllers\API\V1\CacheController::class, 'clearByType']);
            Route::delete('/page/{page}', [\App\Http\Controllers\API\V1\CacheController::class, 'clearPage']);
            Route::post('/optimize', [\App\Http\Controllers\API\V1\CacheController::class, 'optimize']);
            Route::delete('/flush', [\App\Http\Controllers\API\V1\CacheController::class, 'flush']);
            Route::get('/stats', [\App\Http\Controllers\API\V1\CacheController::class, 'stats']);
        });

        // DOTM endpoints - for users with DOTM access (admin/superadmin OR moderator+staff OR staff)
        Route::middleware(['jwt.auth', 'dotm.access'])->group(function () {
            Route::prefix('admin')->group(function () {
                // General DOTM endpoints - accessible to all DOTM users
                Route::get('/dashboard', [DotmAdminController::class, 'dashboard']);
                Route::get('/requests', [DotmAdminController::class, 'getAllRequests']);
                Route::get('/requests/{id}', [DotmAdminController::class, 'getRequestDetails']);
                Route::get('/requests/{id}/messages', [DotmMessageController::class, 'getMessagesByRequestId']);
                Route::post('/requests/{id}/messages', [DotmMessageController::class, 'sendMessageByRequestId']);
                Route::get('/documents', [DotmAdminController::class, 'getDocuments']);
                Route::get('/documents/users', [DotmAdminController::class, 'getDocumentUsers']);
                Route::get('/documents/pending', [DotmAdminController::class, 'getPendingDocuments']);
                Route::get('/conversations', [DotmMessageController::class, 'getConversations']);
                Route::get('/staff', [DotmAdminController::class, 'getAvailableStaff']);
                
                // Admin-only endpoints - require admin or superadmin role
                Route::middleware(['ability:view'])->group(function () {
                    Route::put('/requests/{id}', [DotmAdminController::class, 'updateRequest']);
                    Route::put('/requests/{id}/status', [DotmAdminController::class, 'updateRequestStatus']);
                    Route::put('/requests/{id}/assign', [DotmAdminController::class, 'assignRequest']);
                    Route::put('/documents/{id}/verify', [DotmAdminController::class, 'verifyDocument']);
                    Route::get('/staff/users', [DotmAdminController::class, 'getUsersForStaffAssignment']);
                });
            });

            // Staff endpoints - for users with staff role or DOTM access to view their assigned requests
            Route::prefix('staff')->group(function () {
                Route::get('/requests', [DotmAdminController::class, 'getStaffAssignedRequests']);
            });
        });
    });
});