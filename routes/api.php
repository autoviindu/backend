<?php


use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\V1\AuthController;
use App\Http\Controllers\API\V1\HomeCarController;
use App\Http\Controllers\Api\V1\FilterController;
use app\Providers\RouteServiceProvider;

Route::prefix('v1')->group(function () {
    Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
        return $request->user();
    })->name('user.profile');

    // Route::middleware('throttle:10,1')->group(function () {
    //     Route::post('/register', [AuthController::class, 'registerUser'])->name('register');
    //     Route::post('/login', [AuthController::class, 'loginUser'])->name('login');
    // });


    Route::post('/login', [AuthController::class, 'loginUser'])
        ->middleware('throttle:login')
        ->name('login');

    Route::post('/register', [AuthController::class, 'registerUser'])
        ->middleware('throttle:register')
        ->name('register');


    Route::get('/home-data', [HomeCarController::class, 'homePageData'])->name('home.data');
    Route::get('/new-car/{brand}/{model}', [FilterController::class, 'fetchNewCarDetails'])->name('fetchCar.data');
    Route::Post('/compare-cars', [FilterController::class, 'postCarComparison']) ->name('fetchCar.comparison');
    Route::get('/getCarList', [FilterController::class, 'getCarList']) ->name('fetchCar.list');
        
});