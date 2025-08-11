<?php

use App\Http\Controllers\Api\AuthController;
use App\Domain\Users\Presentation\Controllers\UserController;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\CheckStaffRole;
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

// Маршруты для аутентификации
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    
    // Защищенные маршруты аутентификации
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/logout-all', [AuthController::class, 'logoutAll']);
    });
});

// Защищенные API маршруты
Route::middleware(['auth:sanctum', \App\Http\Middleware\ClearCacheAfterMutation::class])->group(function () {
    
    // Маршруты для пользователей
    Route::prefix('users')->group(function () {
        // Маршруты доступные всем аутентифицированным пользователям
        Route::get('/profile', function (Request $request) {
            return response()->json(['data' => $request->user()]);
        });
        
        // Маршруты только для персонала
        Route::middleware(CheckStaffRole::class)->group(function () {
            Route::get('/', [UserController::class, 'index']);
            Route::get('/search', [UserController::class, 'search']);
            Route::get('/statistics', [UserController::class, 'statistics']);
            Route::get('/role/{role}', [UserController::class, 'getByRole']);
            Route::get('/{id}', [UserController::class, 'show']);
            Route::post('/{id}/verify-email', [UserController::class, 'verifyEmail']);
        });
        
        // Маршруты только для администраторов
        Route::middleware([CheckRole::class . ':admin'])->group(function () {
            Route::post('/', [UserController::class, 'store']);
            Route::put('/{id}', [UserController::class, 'update']);
            Route::delete('/{id}', [UserController::class, 'destroy']);
        });
    });
    
    // Маршруты для товаров
    Route::prefix('products')->group(function () {
        // Публичные маршруты для просмотра товаров (без аутентификации)
        Route::withoutMiddleware(['auth:sanctum'])->group(function () {
            Route::get('/', [\App\Domain\Products\Presentation\Controllers\ProductController::class, 'index']);
            Route::get('/featured', [\App\Domain\Products\Presentation\Controllers\ProductController::class, 'featured']);
            Route::get('/category/{categoryId}', [\App\Domain\Products\Presentation\Controllers\ProductController::class, 'byCategory']);
            Route::get('/{id}', [\App\Domain\Products\Presentation\Controllers\ProductController::class, 'show']);
            Route::get('/{id}/related', [\App\Domain\Products\Presentation\Controllers\ProductController::class, 'related']);
        });
        
        // Маршруты только для персонала
        Route::middleware(CheckStaffRole::class)->group(function () {
            Route::post('/', [\App\Domain\Products\Presentation\Controllers\ProductController::class, 'store']);
            Route::put('/{id}', [\App\Domain\Products\Presentation\Controllers\ProductController::class, 'update']);
            Route::delete('/{id}', [\App\Domain\Products\Presentation\Controllers\ProductController::class, 'destroy']);
            Route::post('/{id}/stock', [\App\Domain\Products\Presentation\Controllers\ProductController::class, 'updateStock']);
        });
    });
    
    // Маршруты для категорий
    Route::prefix('categories')->group(function () {
        // Публичные маршруты для просмотра категорий (без аутентификации)
        Route::withoutMiddleware(['auth:sanctum'])->group(function () {
            Route::get('/', [\App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'index']);
            Route::get('/roots', [\App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'roots']);
            Route::get('/{id}', [\App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'show']);
            Route::get('/{id}/children', [\App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'children']);
            Route::get('/{id}/breadcrumbs', [\App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'breadcrumbs']);
        });
        
        // Маршруты только для персонала (управление категориями будет добавлено позже)
        Route::middleware(CheckStaffRole::class)->group(function () {
            // Управление категориями
        });
    });
    
    // Маршруты для заказов
    Route::prefix('orders')->group(function () {
        // Маршруты для покупателей (свои заказы)
        
        // Маршруты только для персонала
        Route::middleware(CheckStaffRole::class)->group(function () {
            // Управление всеми заказами
        });
    });
    
    // Маршруты для корзины
    Route::prefix('cart')->group(function () {
        // Маршруты корзины доступны всем аутентифицированным пользователям
    });
    
    // Маршруты для платежей
    Route::prefix('payments')->group(function () {
        // Маршруты платежей
        
        // Маршруты только для персонала
        Route::middleware(CheckStaffRole::class)->group(function () {
            // Управление платежами
        });
    });
    
    // Административные маршруты
    Route::prefix('admin')->middleware([CheckRole::class . ':admin'])->group(function () {
        // Только для администраторов
        Route::get('/dashboard', function () {
            return response()->json(['message' => 'Панель администратора']);
        });
    });
});
