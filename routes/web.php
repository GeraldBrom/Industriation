<?php

use Illuminate\Support\Facades\Route;

// Подключаем статические страницы
require __DIR__.'/static-page.php';

// Подключаем пользовательские страницы
require __DIR__.'/user.php';

// Главная страница
Route::get('/', function () {
    return view('pages.home');
})->name('home');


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
            'queue' => 'ok'
        ]
    ]);
});

// Тест Vue компонентов
Route::get('/test-vue', function () {
    return view('test-vue-components');
});

// OpenAPI спецификация с автоматическим cache busting
Route::get('/resources/swagger/ShopOpenAPI.yaml', function () {
    $path = resource_path('swagger/ShopOpenAPI.yaml');
    
    if (!file_exists($path)) {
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
    
    if (!$foundPath) {
        return response('# OpenAPI спецификация не найдена
# Файл ShopOpenAPI.yaml не найден ни в одном из ожидаемых мест:
# ' . implode("\n# ", $possiblePaths), 404, [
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
        'ETag' => '"' . md5_file($foundPath) . '"',
        'X-File-Version' => $fileVersion,
        'X-OpenAPI-Source-Path' => $foundPath
    ]);
});

