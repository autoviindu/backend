<?php

use Illuminate\Support\Facades\Route;

// Admin routes - all admin pages serve the same React app
Route::prefix('admin')->group(function () {
    // Catch all admin routes and serve the React admin app
    Route::get('/{path?}', function () {
        return view('admin');
    })->where('path', '.*');
});

// Main welcome route
Route::get('/', function () {
    return view('welcome');
});

// Catch-all route for frontend (exclude storage and api)
Route::get('/{path?}', function () {
    return view('welcome'); // or your frontend app
})->where('path', '^(?!storage|api).*$');

