<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProviderController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\BookingController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    
    // Provider routes (only for providers)
    Route::middleware('provider')->group(function () {
        Route::post('/providers', [ProviderController::class, 'store']);
        Route::post('/services', [ServiceController::class, 'store']);
        Route::post('/availabilities', [AvailabilityController::class, 'store']);
    });
    
    // Routes accessible by both customers and providers
    Route::get('/providers', [ProviderController::class, 'index']);
    Route::get('/providers/{id}', [ProviderController::class, 'show']);
    Route::get('/services', [ServiceController::class, 'index']);
    Route::get('/services/{id}', [ServiceController::class, 'show']);
    Route::get('/providers/{id}/availabilities', [AvailabilityController::class, 'getProviderAvailabilities']);
    
    // Booking routes (for customers)
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::get('/bookings', [BookingController::class, 'index']);
    Route::post('/bookings/{id}/cancel', [BookingController::class, 'cancel']);
    Route::get('/services/{id}/available-slots', [BookingController::class, 'getAvailableSlots']);
});