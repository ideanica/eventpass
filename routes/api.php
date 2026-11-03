<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventPassController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('register', [AuthController::class, 'register']);
    Route::get('user', [AuthController::class, 'user']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('guest/{token}', [EventPassController::class, 'publicGuest']);
    Route::middleware('auth')->group(function () {
        Route::get('dashboard', [EventPassController::class, 'dashboard']);
        Route::get('events', [EventPassController::class, 'events']);
        Route::post('events', [EventPassController::class, 'storeEvent']);
        Route::patch('events/{event}', [EventPassController::class, 'updateEvent']);
        Route::delete('events/{event}', [EventPassController::class, 'destroyEvent']);
        Route::get('events/{event}/guests', [EventPassController::class, 'guests']);
        Route::post('events/{event}/guests', [EventPassController::class, 'storeGuest']);
        Route::patch('guests/{guest}', [EventPassController::class, 'updateGuest']);
        Route::delete('guests/{guest}', [EventPassController::class, 'destroyGuest']);
        Route::post('guests/{guest}/rsvp', [EventPassController::class, 'rsvp']);
        Route::post('guests/{guest}/check-in', [EventPassController::class, 'checkIn']);
    });
});
