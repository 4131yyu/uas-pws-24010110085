<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;

Route::prefix('v1')->group(function (): void {
    // === START FASE 0: CORE (Abiyyu) ===
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('api.v1.auth.login');

    Route::post('/auth/refresh', [AuthController::class, 'refresh'])
        ->name('api.v1.auth.refresh');
    // === END FASE 0: CORE (Abiyyu) ===

    Route::middleware('auth:api')->group(function (): void {
        // === START FASE 0: CORE (Abiyyu) ===
        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->name('api.v1.auth.logout');

        Route::get('/auth/me', [AuthController::class, 'me'])
            ->name('api.v1.auth.me');
        // === END FASE 0: CORE (Abiyyu) ===

        // === START R1: categories (Abiyyu) ===
        Route::middleware('can:manage-categories')->group(function (): void {
            Route::apiResource('categories', CategoryController::class)
                ->names([
                    'index' => 'api.v1.categories.index',
                    'store' => 'api.v1.categories.store',
                    'show' => 'api.v1.categories.show',
                    'update' => 'api.v1.categories.update',
                    'destroy' => 'api.v1.categories.destroy',
                ]);
        });
        // === END R1: categories (Abiyyu) ===
    });
});

// === START FASE 0: CORE (Abiyyu) ===
Route::fallback(function () {
    return response()->json([
        'message' => 'Endpoint tidak ditemukan.',
    ], 404);
})->name('api.fallback');
// === END FASE 0: CORE (Abiyyu) ===