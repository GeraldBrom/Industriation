<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// SMS авторизация
Route::prefix('sms-auth')->group(function () {
    Route::get('/config', [App\Domain\Auth\Presentation\Controllers\SmsAuthController::class, 'getConfig']);
    Route::post('/send-code', [App\Domain\Auth\Presentation\Controllers\SmsAuthController::class, 'sendCode']);
    Route::post('/verify-code', [App\Domain\Auth\Presentation\Controllers\SmsAuthController::class, 'verifyCode']);
    
    // Защищенные маршруты для авторизованных пользователей
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [App\Domain\Auth\Presentation\Controllers\SmsAuthController::class, 'me']);
        Route::post('/logout', [App\Domain\Auth\Presentation\Controllers\SmsAuthController::class, 'logout']);
    });
});

// Маршруты для категорий (публичные, домен Catalog)
Route::prefix('categories')->group(function () {
    Route::get('/', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'index']);
    Route::get('/active', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'active']);
    Route::get('/root', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'root']);
    Route::get('/tree', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'index']);
    Route::get('/by-level', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'byLevel']);
    Route::get('/search', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'search']);
    Route::get('/stats', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'stats']);
    Route::get('/roots', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'roots']);
    Route::get('/slug/{slug}', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'showBySlug']);
    Route::get('/{id}', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'show']);
    Route::get('/{id}/children', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'children']);
    Route::get('/{id}/breadcrumbs', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'breadcrumbs']);
    Route::get('/{id}/matrix', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'matrix']);
    Route::get('/{id}/filterable-attributes', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'filterableAttributes']);
    Route::put('/{id}/matrix', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'updateMatrix']);
    
    // Административные маршруты
    Route::middleware(['auth:sanctum', 'check-staff'])->group(function () {
        Route::post('/', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'store']);
        Route::put('/{id}', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'update']);
        Route::delete('/{id}', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'destroy']);
        Route::post('/{id}/activate', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'activate']);
        Route::post('/{id}/deactivate', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'deactivate']);
    });
});

// Маршруты для производителей
Route::prefix('manufacturers')->group(function () {
    Route::get('/', [App\Domain\Manufacturers\Presentation\Controllers\ManufacturerController::class, 'index']);
    Route::get('/{id}', [App\Domain\Manufacturers\Presentation\Controllers\ManufacturerController::class, 'show']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/', [App\Domain\Manufacturers\Presentation\Controllers\ManufacturerController::class, 'store']);
        Route::put('/{id}', [App\Domain\Manufacturers\Presentation\Controllers\ManufacturerController::class, 'update']);
        Route::delete('/{id}', [App\Domain\Manufacturers\Presentation\Controllers\ManufacturerController::class, 'destroy']);
    });
});

// Маршруты для товаров
Route::prefix('products')->group(function () {
    Route::get('/', [App\Domain\Products\Presentation\Controllers\ProductController::class, 'index']);
    Route::get('/featured', [App\Domain\Products\Presentation\Controllers\ProductController::class, 'featured']);
    Route::get('/category/{categoryId}', [App\Domain\Products\Presentation\Controllers\ProductController::class, 'byCategory']);
    Route::get('/{id}', [App\Domain\Products\Presentation\Controllers\ProductController::class, 'show']);
    Route::get('/{id}/related', [App\Domain\Products\Presentation\Controllers\ProductController::class, 'related']);

    // Создание/обновление/удаление и обмен остатками доступны только персоналу
    Route::middleware(['auth:sanctum', 'check-staff'])->group(function () {
        Route::post('/', [App\Domain\Products\Presentation\Controllers\ProductController::class, 'store']);
        Route::put('/{id}', [App\Domain\Products\Presentation\Controllers\ProductController::class, 'update']);
        Route::delete('/{id}', [App\Domain\Products\Presentation\Controllers\ProductController::class, 'destroy']);
        Route::post('/{id}/stock', [App\Domain\Products\Presentation\Controllers\ProductController::class, 'updateStock']);
    });
});

// Маршруты для контактных форм
Route::prefix('contacts')->group(function () {
    Route::post('/form', [App\Domain\Contacts\Presentation\Controllers\ContactController::class, 'submitForm']);
});
