<?php

use App\Domain\Catalog\Presentation\Controllers\Web\CatalogWebController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Главная страница
Route::get('/', function () {
    return view('pages.home');
})->name('home');

// Подключаем статические страницы
require __DIR__.'/static-page.php';

// Выход из системы
Route::get('/logout', function () {
    // Получаем токен из cookie (используем $_COOKIE, так как request()->cookie() не работает с незашифрованными cookies)
    $token = $_COOKIE['auth_token'] ?? null;
    
    if ($token) {
        // Находим токен в базе данных и удаляем его
        $personalAccessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($token);
        if ($personalAccessToken) {
            $personalAccessToken->delete();
        }
    }
    
    // Также выходим из обычной сессии Laravel (если есть)
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    $response = redirect()->route('home');
    
    // Очищаем cookie с токеном
    $cookie = cookie('auth_token', '', -1, '/', null, false, false, false, 'Lax');
    
    return $response->withCookie($cookie);
})->name('logout');

// API документация
Route::get('/docs/api', function () {
    return view('docs.api');
});



// Health check endpoint
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toISOString(),
        'services' => [
            'database' => 'ok',
            'cache' => 'ok',
            'queue' => 'ok',
        ],
    ]);
});

// Тест Vue компонентов
Route::get('/test-vue', function () {
    return view('test-vue-components');
});

// OpenAPI спецификация с автоматическим cache busting
Route::get('/resources/swagger/ShopOpenAPI.yaml', function () {
    $path = resource_path('swagger/ShopOpenAPI.yaml');

    if (! file_exists($path)) {
        abort(404, 'OpenAPI спецификация не найдена');
    }

    $content = file_get_contents($path);

    return response($content, 200, [
        'Content-Type' => 'application/x-yaml',
        'Content-Disposition' => 'inline; filename="ShopOpenAPI.yaml"',
        'Access-Control-Allow-Origin' => '*',
        'Access-Control-Allow-Methods' => 'GET, OPTIONS',
        'Access-Control-Allow-Headers' => 'Content-Type, Authorization',
        'Cache-Control' => 'public, max-age=3600',
    ]);
});

// Альтернативный роут для API спецификации (YAML)
Route::get('/api/openapi.yaml', function () {
    // Возможные пути к файлу OpenAPI спецификации
    $possiblePaths = [
        resource_path('swagger/ShopOpenAPI.yaml'),
        base_path('resources/swagger/ShopOpenAPI.yaml'),
        storage_path('app/swagger/ShopOpenAPI.yaml'),
        public_path('swagger/ShopOpenAPI.yaml'),
        base_path('ShopOpenAPI.yaml'),
        base_path('docs/ShopOpenAPI.yaml'),
        base_path('api-docs/ShopOpenAPI.yaml'),
    ];

    $foundPath = null;

    // Ищем файл в возможных местах
    foreach ($possiblePaths as $path) {
        if (file_exists($path)) {
            $foundPath = $path;
            break;
        }
    }

    if (! $foundPath) {
        return response('# OpenAPI спецификация не найдена
# Файл ShopOpenAPI.yaml не найден ни в одном из ожидаемых мест:
# '.implode("\n# ", $possiblePaths), 404, [
            'Content-Type' => 'application/x-yaml',
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization',
        ]);
    }

    $content = file_get_contents($foundPath);
    $lastModified = filemtime($foundPath);
    $fileVersion = $lastModified;

    return response($content, 200, [
        'Content-Type' => 'application/x-yaml',
        'Access-Control-Allow-Origin' => '*',
        'Access-Control-Allow-Methods' => 'GET, OPTIONS',
        'Access-Control-Allow-Headers' => 'Content-Type, Authorization',
        'Cache-Control' => 'public, max-age=3600',
        'Last-Modified' => gmdate('D, d M Y H:i:s T', $lastModified),
        'ETag' => '"'.md5_file($foundPath).'"',
        'X-File-Version' => $fileVersion,
        'X-OpenAPI-Source-Path' => $foundPath,
    ]);
});

// Пользовательские страницы (перед catch-all роутом)
Route::get('/cart', function () {
    return view('pages.user.cart-checkout.cart-checkout');
})->name('cart');

Route::get('/compare', function () {
    return view('pages.user.compare.compare');
})->name('compare');

Route::get('/wishlist', function () {
    return view('pages.user.wishlist.wishlist');
})->name('wishlist');



// Каталог товаров
Route::get('/catalog', [CatalogWebController::class, 'index'])->name('catalog.index');
Route::get('/catalog/search', [CatalogWebController::class, 'search'])->name('catalog.search');

// Поиск товаров
Route::prefix('search')->name('search.')->group(function () {
    // Основная страница поиска
    Route::get('/', [App\Http\Controllers\SearchController::class, 'index'])->name('index');

    // Быстрый поиск (форма)
    Route::post('/quick', [App\Http\Controllers\SearchController::class, 'quickSearch'])->name('quick');

    // AJAX автодополнение
    Route::get('/autocomplete', [App\Http\Controllers\SearchController::class, 'autocomplete'])->name('autocomplete');

    // AJAX поиск по SKU
    Route::get('/sku', [App\Http\Controllers\SearchController::class, 'searchBySku'])->name('sku');

    // Похожие товары (компонент)
    Route::get('/similar/{productId}', [App\Http\Controllers\SearchController::class, 'similar'])->name('similar');
});

// Категории каталога
Route::get('/catalog/{slug}', [CatalogWebController::class, 'category'])->name('catalog.category');

// Catch-all роут для товаров (должен быть в самом конце)
// Товары отображаются только по /{slug}
Route::get('/{slug}', function (string $slug, \Illuminate\Http\Request $request) {
    // Сначала проверяем, не является ли это зарезервированным путем
    $reservedPaths = ['api', 'admin', 'docs', 'health', 'test-vue', 'resources', 'logout'];
    if (in_array($slug, $reservedPaths)) {
        abort(404);
    }

    // Проверяем, существует ли категория с таким slug
    $category = \App\Models\Category::where('slug', $slug)->where('is_active', true)->first();

    if ($category) {
        return app(\App\Domain\Catalog\Presentation\Controllers\Web\CatalogWebController::class)->category($slug, $request);
    }

    // Если категории нет, проверяем товары по slug
    return app(\App\Domain\Products\Presentation\Controllers\Web\ProductWebController::class)->showBySlug($slug);
})->name('dynamic.slug');
