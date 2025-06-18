<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\V1\HomeCarController;
use App\Http\Controllers\API\V1\AuthController;

Route::prefix('v1')->group(function () {
    Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
        return $request->user();
    })->name('user.profile');

    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/register', [AuthController::class, 'registerUser'])->name('register');
        Route::post('/login', [AuthController::class, 'loginUser'])->name('login');
    });

    Route::get('/home-data', [HomeCarController::class, 'homePageData'])->name('home.data');
});