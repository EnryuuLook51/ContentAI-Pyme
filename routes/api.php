<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogItemController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\OptionsController;
use App\Http\Controllers\Api\ResearchResultsController;
use Illuminate\Support\Facades\Route;

// API REST v1 (prefijo /api/v1). Documentación: docs/API.md
Route::name('api.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login');

    Route::middleware(['auth:sanctum', 'throttle:api', 'active'])->group(function () {
        Route::get('/yo', [AuthController::class, 'me'])->name('me');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::middleware(['role:pyme_manager', 'company'])->group(function () {
            Route::apiResource('catalogo', CatalogItemController::class)->parameters(['catalogo' => 'item'])
                ->except('update')->names('catalog');
            Route::put('/catalogo/{item}', [CatalogItemController::class, 'update'])->name('catalog.update');
        });

        Route::middleware(['role:pyme_manager,content_creator', 'company'])->group(function () {
            Route::get('/opciones', OptionsController::class)->name('options');
            Route::get('/contenidos', [ContentController::class, 'index'])->name('contents.index');
            Route::get('/contenidos/{contentRequest}', [ContentController::class, 'show'])->name('contents.show');
            Route::post('/contenidos', [ContentController::class, 'store'])->middleware('throttle:ai-generation')->name('contents.store');
        });

        Route::get('/resultados', ResearchResultsController::class)
            ->middleware('role:pyme_manager,evaluator,admin')->name('results');
    });
});
