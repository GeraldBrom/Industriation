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
    Route::post('/verify-phone', [App\Domain\Auth\Presentation\Controllers\SmsAuthController::class, 'verifyPhone']);

    // Защищенные маршруты для авторизованных пользователей
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [App\Domain\Auth\Presentation\Controllers\SmsAuthController::class, 'me']);
        Route::post('/logout', [App\Domain\Auth\Presentation\Controllers\SmsAuthController::class, 'logout']);
    });
});

// Маршруты каталога (публичные, домен Catalog)
Route::prefix('catalog')->name('catalog.api.')->middleware('page-cache')->group(function () {

    // === ОСНОВНЫЕ МАРШРУТЫ КАТАЛОГА ===
    Route::get('/', [App\Domain\Catalog\Presentation\Controllers\CatalogController::class, 'index'])->name('index');
    Route::get('/search', [App\Domain\Catalog\Presentation\Controllers\CatalogController::class, 'search'])->name('search');

    // === КАТЕГОРИИ В КАТАЛОГЕ ===
    Route::prefix('categories')->name('categories.')->group(function () {
        Route::get('/', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'index'])->name('index');
        Route::get('/tree', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'tree'])->name('tree');
        Route::get('/roots', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'roots'])->name('roots');
        Route::get('/active', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'active'])->name('active');
        Route::get('/slug/{slug}', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'showBySlug'])->name('show-by-slug');
        Route::get('/{id}', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'show'])->name('show');
        Route::get('/{id}/children', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'children'])->name('children');
        Route::get('/{id}/breadcrumbs', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'breadcrumbs'])->name('breadcrumbs');
        Route::get('/{id}/attributes/matrix', [App\Domain\Catalog\Presentation\Controllers\CategoryController::class, 'matrix'])->name('matrix');
    });

    // === ТОВАРЫ В КАТАЛОГЕ ===
    Route::prefix('products')->name('products.')->group(function () {
        Route::get('/', [App\Domain\Catalog\Presentation\Controllers\CatalogController::class, 'products'])->name('index');
        Route::get('/category/{categoryId}', [App\Domain\Catalog\Presentation\Controllers\CatalogController::class, 'productsByCategory'])->name('by-category');
        Route::get('/featured', [App\Domain\Catalog\Presentation\Controllers\CatalogController::class, 'featuredProducts'])->name('featured');
        Route::get('/search', [App\Domain\Catalog\Presentation\Controllers\CatalogController::class, 'searchProducts'])->name('search');
        Route::get('/{slug}', [App\Domain\Catalog\Presentation\Controllers\CatalogController::class, 'productDetailsBySlug'])->name('show');
        Route::get('/{id}/related', [App\Domain\Catalog\Presentation\Controllers\CatalogController::class, 'relatedProducts'])->name('related');
    });

    // === ФИЛЬТРЫ ===
    Route::prefix('filters')->name('filters.')->group(function () {
        Route::get('/category/{categoryId}', [App\Domain\Catalog\Presentation\Controllers\FilterController::class, 'forCategory'])->name('for-category');
        Route::post('/catalog', [App\Domain\Catalog\Presentation\Controllers\FilterController::class, 'applyCatalog'])->name('apply-catalog');
    });
});

// Административные маршруты для управления категориями (домен Catalog)
Route::prefix('admin/categories')->name('admin.categories.')->middleware(['auth:sanctum'])->group(function () {
    Route::get('/', [App\Domain\Catalog\Presentation\Controllers\AdminCategoryController::class, 'index'])->name('index');
    Route::post('/', [App\Domain\Catalog\Presentation\Controllers\AdminCategoryController::class, 'store'])->name('store');
    Route::get('/{id}', [App\Domain\Catalog\Presentation\Controllers\AdminCategoryController::class, 'show'])->name('show');
    Route::put('/{id}', [App\Domain\Catalog\Presentation\Controllers\AdminCategoryController::class, 'update'])->name('update');
    Route::delete('/{id}', [App\Domain\Catalog\Presentation\Controllers\AdminCategoryController::class, 'destroy'])->name('destroy');
    Route::patch('/{id}/activate', [App\Domain\Catalog\Presentation\Controllers\AdminCategoryController::class, 'activate'])->name('activate');
    Route::patch('/{id}/deactivate', [App\Domain\Catalog\Presentation\Controllers\AdminCategoryController::class, 'deactivate'])->name('deactivate');
    Route::get('/{id}/tree', [App\Domain\Catalog\Presentation\Controllers\AdminCategoryController::class, 'tree'])->name('tree');
    Route::post('/{id}/move', [App\Domain\Catalog\Presentation\Controllers\AdminCategoryController::class, 'move'])->name('move');
    Route::get('/stats', [App\Domain\Catalog\Presentation\Controllers\AdminCategoryController::class, 'stats'])->name('stats');
    Route::put('/{id}/attributes/matrix', [App\Domain\Catalog\Presentation\Controllers\AdminCategoryController::class, 'updateMatrix'])->name('update-matrix');
});

// Маршруты для производителей
Route::prefix('manufacturers')->group(function () {
    Route::get('/', [App\Domain\Manufacturers\Presentation\Controllers\ManufacturerController::class, 'index'])->middleware('page-cache');
    Route::get('/{id}', [App\Domain\Manufacturers\Presentation\Controllers\ManufacturerController::class, 'show'])->middleware('page-cache');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/', [App\Domain\Manufacturers\Presentation\Controllers\ManufacturerController::class, 'store']);
        Route::put('/{id}', [App\Domain\Manufacturers\Presentation\Controllers\ManufacturerController::class, 'update']);
        Route::delete('/{id}', [App\Domain\Manufacturers\Presentation\Controllers\ManufacturerController::class, 'destroy']);
    });
});

// Маршруты для товаров
Route::prefix('products')->group(function () {
    Route::get('/', [App\Domain\Products\Presentation\Controllers\ProductController::class, 'index'])->middleware('page-cache');
    Route::get('/featured', [App\Domain\Products\Presentation\Controllers\ProductController::class, 'featured'])->middleware('page-cache');
    Route::get('/category/{categoryId}', [App\Domain\Products\Presentation\Controllers\ProductController::class, 'byCategory'])->middleware('page-cache');

    Route::get('/{id}', [App\Domain\Products\Presentation\Controllers\ProductController::class, 'show'])->middleware('page-cache');
    Route::get('/{id}/related', [App\Domain\Products\Presentation\Controllers\ProductController::class, 'related'])->middleware('page-cache');
    Route::get('/{id}/accessories', [App\Domain\Products\Presentation\Controllers\ProductController::class, 'accessories'])->middleware('page-cache');

    // Создание/обновление/удаление и обмен остатками доступны только персоналу (проверка в контроллере)
    Route::middleware(['auth:sanctum'])->group(function () {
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

// Маршруты для корзины (с поддержкой сессий и токенов)
Route::prefix('cart')->name('cart.')->group(function () {
    // Публичные маршруты корзины (работают и для гостей, и для авторизованных)
    Route::get('/', [App\Domain\Cart\Presentation\Controllers\CartController::class, 'show'])->name('show');
    Route::post('/items', [App\Domain\Cart\Presentation\Controllers\CartController::class, 'addItem'])->name('add-item');
    Route::put('/items/{productId}', [App\Domain\Cart\Presentation\Controllers\CartController::class, 'updateItem'])->name('update-item');
    Route::delete('/items/{productId}', [App\Domain\Cart\Presentation\Controllers\CartController::class, 'removeItem'])->name('remove-item');
    Route::delete('/clear', [App\Domain\Cart\Presentation\Controllers\CartController::class, 'clear'])->name('clear');
    Route::get('/items-count', [App\Domain\Cart\Presentation\Controllers\CartController::class, 'getItemsCount'])->name('items-count');
    Route::get('/total', [App\Domain\Cart\Presentation\Controllers\CartController::class, 'getTotalAmount'])->name('total');

    // Объединение корзин после авторизации (требует токен)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/merge', [App\Domain\Cart\Presentation\Controllers\CartController::class, 'merge'])->name('merge');
    });
});

// Маршруты для заказов
Route::prefix('orders')->name('orders.')->group(function () {
    // Публичные маршруты (для гостей и авторизованных) - без CSRF проверки для API
    Route::post('/', [App\Domain\Orders\Presentation\Controllers\OrderController::class, 'store'])
        ->middleware([
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            App\Http\Middleware\WebAuthMiddleware::class
        ]) // Добавляем middleware для сессий и аутентификации
        ->name('store');
    
    // Защищенные маршруты (только для владельца заказа)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/', [App\Domain\Orders\Presentation\Controllers\OrderController::class, 'index'])->name('index');
        Route::get('/{orderNumber}', [App\Domain\Orders\Presentation\Controllers\OrderController::class, 'show'])->name('show');
        Route::put('/{orderNumber}/confirm', [App\Domain\Orders\Presentation\Controllers\OrderController::class, 'confirm'])->name('confirm');
        Route::put('/{orderNumber}/cancel', [App\Domain\Orders\Presentation\Controllers\OrderController::class, 'cancel'])->name('cancel');
    });

    // Административные маршруты (только для админов)
    Route::middleware(['auth:sanctum'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [App\Domain\Orders\Presentation\Controllers\OrderController::class, 'adminIndex'])->name('index');
        Route::put('/{orderNumber}/status', [App\Domain\Orders\Presentation\Controllers\OrderController::class, 'updateStatus'])->name('update-status');
    });
});

// Публичные маршруты для получения информации о товарах (для гостевого избранного)
Route::prefix('wishlist')->name('wishlist.public.')->group(function () {
    // Получение товаров по ID для гостей
    Route::post('/products', [App\Domain\Wishlist\Presentation\Controllers\WishlistController::class, 'getGuestWishlistProducts'])->name('products');
});

// Маршруты для избранного (требуют авторизации)
Route::prefix('wishlist')->name('wishlist.')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [App\Domain\Wishlist\Presentation\Controllers\WishlistController::class, 'index'])->name('index');
    Route::post('/add', [App\Domain\Wishlist\Presentation\Controllers\WishlistController::class, 'store'])->name('add');
    Route::delete('/remove', [App\Domain\Wishlist\Presentation\Controllers\WishlistController::class, 'destroy'])->name('remove');
    Route::post('/merge', [App\Domain\Wishlist\Presentation\Controllers\WishlistController::class, 'merge'])->name('merge');
});

// Публичные маршруты для получения информации о товарах (для гостевого сравнения)
Route::prefix('compare')->name('compare.public.')->group(function () {
    // Получение товаров по ID для гостей
    Route::post('/products', [App\Domain\Products\Presentation\Controllers\CompareController::class, 'getGuestCompareProducts'])->name('products');
});

// Маршруты для сравнения товаров (требуют авторизации)
Route::prefix('compare')->name('compare.')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [App\Domain\Products\Presentation\Controllers\CompareController::class, 'index'])->name('index');
    Route::post('/add', [App\Domain\Products\Presentation\Controllers\CompareController::class, 'store'])->name('add');
    Route::delete('/remove', [App\Domain\Products\Presentation\Controllers\CompareController::class, 'destroy'])->name('remove');
    Route::post('/merge', [App\Domain\Products\Presentation\Controllers\CompareController::class, 'merge'])->name('merge');
});

// Маршруты для поиска товаров через Elasticsearch
Route::prefix('search')->name('search.')->group(function () {
    // Основной поиск товаров
    Route::get('/', [App\Http\Controllers\Api\SearchController::class, 'search'])->name('products');
    
    // Быстрый поиск по SKU
    Route::get('/sku', [App\Http\Controllers\Api\SearchController::class, 'searchBySku'])->name('by-sku');
    
    // Автодополнение для поиска
    Route::get('/autocomplete', [App\Http\Controllers\Api\SearchController::class, 'autocomplete'])->name('api.autocomplete');
    
    // Поиск похожих товаров
    Route::get('/similar/{productId}', [App\Http\Controllers\Api\SearchController::class, 'similar'])->name('similar');
    
    // Получение агрегаций для фильтров
    Route::get('/aggregations', [App\Http\Controllers\Api\SearchController::class, 'aggregations'])->name('aggregations');
    
    // Статистика поиска
    Route::get('/stats', [App\Http\Controllers\Api\SearchController::class, 'stats'])->name('stats');
});
