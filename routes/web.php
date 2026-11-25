<?php

use App\Http\Controllers\Api\SystemController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::get('/ping', [SystemController::class, 'ping']);
});

// Semua URL non-API diarahkan ke SPA (Vue Router).
Route::view('/{any?}', 'app')->where('any', '^(?!api(/|$)).*$');
