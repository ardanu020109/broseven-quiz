<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PublicLandingController;
use App\Http\Controllers\Api\SystemController;
use App\Http\Controllers\SpaController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    // SEMENTARA (hapus sebelum deployment)
    Route::get('/ping', [SystemController::class, 'ping']);

    // Publik
    Route::get('/public/landing', PublicLandingController::class)->middleware('throttle:60,1');

    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware(['auth', 'active'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // SEMENTARA: endpoint uji pembatasan role (hapus sebelum deployment)
        Route::prefix('superadmin')->middleware('role:superadmin')->group(function () {
            Route::get('/ping', [SystemController::class, 'rolePing']);
        });

        Route::prefix('teacher')->middleware('role:teacher')->group(function () {
            Route::get('/ping', [SystemController::class, 'rolePing']);
        });

        Route::prefix('student')->middleware('role:student')->group(function () {
            Route::get('/ping', [SystemController::class, 'rolePing']);
        });
    });
});

// Semua URL non-API diarahkan ke SPA (Vue Router).
Route::get('/{any?}', SpaController::class)->where('any', '^(?!api(/|$)).*$');
