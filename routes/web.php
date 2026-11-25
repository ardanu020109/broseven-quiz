<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PublicLandingController;
use App\Http\Controllers\Api\Superadmin\FaqController;
use App\Http\Controllers\Api\Superadmin\WebsiteSettingController;
use App\Http\Controllers\Api\Superadmin\WorkProcedureController;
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

        // ---------------- Superadmin ----------------
        Route::prefix('superadmin')->middleware('role:superadmin')->group(function () {
            // SEMENTARA (hapus sebelum deployment)
            Route::get('/ping', [SystemController::class, 'rolePing']);

            Route::get('/website-settings', [WebsiteSettingController::class, 'show']);
            Route::post('/website-settings', [WebsiteSettingController::class, 'update'])
                ->middleware('throttle:30,1');

            Route::get('/faqs', [FaqController::class, 'index']);
            Route::post('/faqs', [FaqController::class, 'store']);
            Route::put('/faqs/reorder', [FaqController::class, 'reorder']);
            Route::put('/faqs/{faq}', [FaqController::class, 'update'])->whereNumber('faq');
            Route::delete('/faqs/{faq}', [FaqController::class, 'destroy'])->whereNumber('faq');

            Route::get('/work-procedures', [WorkProcedureController::class, 'index']);
            Route::post('/work-procedures', [WorkProcedureController::class, 'store']);
            Route::put('/work-procedures/reorder', [WorkProcedureController::class, 'reorder']);
            Route::put('/work-procedures/{workProcedure}', [WorkProcedureController::class, 'update'])->whereNumber('workProcedure');
            Route::delete('/work-procedures/{workProcedure}', [WorkProcedureController::class, 'destroy'])->whereNumber('workProcedure');
        });

        // SEMENTARA: endpoint uji pembatasan role (hapus sebelum deployment)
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
