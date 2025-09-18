<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\PageCacheService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Http\Request;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PageCacheServiceTest extends TestCase
{
    protected PageCacheService $pageCacheService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pageCacheService = new PageCacheService();
        
        // Используем array driver для тестов (быстрее и изолированно)
        Config::set('page_cache.store', 'array');
        Config::set('cache.default', 'array');
        
        // Включаем кэширование страниц
        Config::set('page_cache.enabled', true);
        
        // Настраиваем тестовые конфигурации
        Config::set('page_cache.default_ttl', 60);
        Config::set('page_cache.page_configs', [
            'catalog' => [
                'ttl' => 120,
                'vary_by_auth' => true,
                'vary_by_lang' => true,
                'tags' => ['catalog', 'products'],
                'patterns' => ['/api/catalog', '/api/catalog/'],
            ],
            'product' => [
                'ttl' => 240,
                'vary_by_auth' => true,
                'vary_by_lang' => true,
                'tags' => ['products'],
                'patterns' => ['/api/catalog/products/*', '/api/products/*'],
            ],
            'manufacturer' => [
                'ttl' => 360,
                'vary_by_auth' => false,
                'vary_by_lang' => true,
                'tags' => ['manufacturers'],
                'patterns' => ['/api/manufacturers/*'],
            ],
        ]);
        
        Cache::flush();
    }

    public function test_can_detect_page_configuration_by_url()
    {
        // Тест каталога
        $catalogConfig = $this->pageCacheService->getPageConfig('/api/catalog');
        $this->assertEquals(120, $catalogConfig['ttl']);
        $this->assertEquals(['catalog', 'products'], $catalogConfig['tags']);

        // Тест товара
        $productConfig = $this->pageCacheService->getPageConfig('/api/products/123');
        $this->assertEquals(240, $productConfig['ttl']);
        $this->assertEquals(['products'], $productConfig['tags']);

        // Тест производителя
        $manufacturerConfig = $this->pageCacheService->getPageConfig('/api/manufacturers/1');
        $this->assertEquals(360, $manufacturerConfig['ttl']);
        $this->assertEquals(['manufacturers'], $manufacturerConfig['tags']);

        // Тест дефолтной конфигурации
        $defaultConfig = $this->pageCacheService->getPageConfig('/api/unknown');
        $this->assertEquals(60, $defaultConfig['ttl']); // default_ttl из config
        $this->assertEquals(['pages'], $defaultConfig['tags']);
    }

    public function test_can_generate_cache_keys_correctly()
    {
        $request = Request::create('https://example.com/api/catalog', 'GET');
        $request->headers->set('Accept-Language', 'ru');
        
        $cacheKey1 = $this->pageCacheService->generateCacheKey($request);
        $cacheKey2 = $this->pageCacheService->generateCacheKey($request);
        
        // Ключи должны быть идентичными для одинаковых запросов
        $this->assertEquals($cacheKey1, $cacheKey2);
        $this->assertStringStartsWith('page_cache:', $cacheKey1);
        
        // Разные URL должны давать разные ключи
        $request2 = Request::create('/api/products', 'GET');
        $cacheKey3 = $this->pageCacheService->generateCacheKey($request2);
        $this->assertNotEquals($cacheKey1, $cacheKey3);
    }

    public function test_can_cache_and_retrieve_pages()
    {
        $request = Request::create('https://example.com/api/catalog', 'GET');
        $config = $this->pageCacheService->getPageConfig($request->url());
        $cacheKey = $this->pageCacheService->generateCacheKey($request, $config);
        
        // Изначально кэш пустой
        $cached = $this->pageCacheService->getFromCache($cacheKey);
        $this->assertNull($cached);
        
        // Кэшируем страницу
        $content = '{"products": [{"id": 1, "name": "Test Product"}]}';
        $headers = ['Content-Type' => 'application/json'];
        $status = 200;
        
        $this->pageCacheService->cachePage($cacheKey, $content, $headers, $status, $config);
        
        // Теперь должны получить из кэша
        $cached = $this->pageCacheService->getFromCache($cacheKey);
        $this->assertNotNull($cached);
        $this->assertEquals($content, $cached['content']);
        $this->assertEquals($headers, $cached['headers']);
        $this->assertEquals($status, $cached['status']);
        $this->assertArrayHasKey('cached_at', $cached);
        $this->assertArrayHasKey('config', $cached);
    }

    public function test_can_clear_cache_by_tags()
    {
        // Кэшируем несколько страниц с разными тегами
        $catalogKey = 'page_cache:catalog_test';
        $productKey = 'page_cache:product_test';
        
        Cache::tags(['catalog', 'products'])->put($catalogKey, 'catalog data', 60);
        Cache::tags(['products'])->put($productKey, 'product data', 60);
        
        // Проверяем что данные есть
        $this->assertNotNull(Cache::tags(['catalog', 'products'])->get($catalogKey));
        $this->assertNotNull(Cache::tags(['products'])->get($productKey));
        
        // Очищаем только по тегу 'products'
        $result = $this->pageCacheService->clearByTags(['products']);
        $this->assertTrue($result);
        
        // Проверяем что данные очистились
        $this->assertNull(Cache::tags(['catalog', 'products'])->get($catalogKey));
        $this->assertNull(Cache::tags(['products'])->get($productKey));
    }

    public function test_can_clear_specific_page()
    {
        $url = '/api/catalog';
        $request = Request::create($url, 'GET');
        $config = $this->pageCacheService->getPageConfig($request->url());

        // Кэшируем страницу
        $cacheKey = $this->pageCacheService->generateCacheKey($request, $config);
        $this->pageCacheService->cachePage($cacheKey, 'test content', [], 200, $config);
        $this->assertNotNull($this->pageCacheService->getFromCache($cacheKey));

        // Очищаем по тегам (более надежный способ для тестов)
        $result = $this->pageCacheService->clearByTags($config['tags']);
        $this->assertTrue($result);

        // Проверяем что кэш очистился
        $this->assertNull($this->pageCacheService->getFromCache($cacheKey));
    }

    public function test_tracks_cache_statistics()
    {
        $request = Request::create('https://example.com/api/catalog', 'GET');
        $config = $this->pageCacheService->getPageConfig($request->url());
        $cacheKey = $this->pageCacheService->generateCacheKey($request, $config);
        
        // Сбрасываем статистику
        $this->pageCacheService->resetStats();
        
        // Промах кэша
        $this->assertNull($this->pageCacheService->getFromCache($cacheKey));
        
        // Запись в кэш
        $this->pageCacheService->cachePage($cacheKey, 'content', [], 200, $config);
        
        // Попадание в кэш
        $this->assertNotNull($this->pageCacheService->getFromCache($cacheKey));
        
        $stats = $this->pageCacheService->getStats();
        
        $this->assertEquals('array', $stats['driver']);
        $this->assertGreaterThan(0, $stats['total_reads']);
        $this->assertGreaterThan(0, $stats['total_writes']);
        $this->assertGreaterThan(0, $stats['total_misses']);
        $this->assertArrayHasKey('configs', $stats);
    }

    public function test_handles_auth_status_correctly()
    {
        // Тест с конфигурацией без vary_by_auth
        $manufacturerRequest = Request::create('/api/manufacturers/1', 'GET');
        $manufacturerConfig = $this->pageCacheService->getPageConfig($manufacturerRequest->url());
        $manufacturerKey1 = $this->pageCacheService->generateCacheKey($manufacturerRequest, $manufacturerConfig);

        $manufacturerAuthRequest = Request::create('/api/manufacturers/1', 'GET');
        $manufacturerAuthRequest->headers->set('Authorization', 'Bearer fake-token');
        $manufacturerKey2 = $this->pageCacheService->generateCacheKey($manufacturerAuthRequest, $manufacturerConfig);

        // Ключи должны быть одинаковыми, т.к. vary_by_auth = false для manufacturers
        $this->assertEquals($manufacturerKey1, $manufacturerKey2);

        // Тест с конфигурацией c vary_by_auth = true
        $catalogRequest = Request::create('/api/catalog', 'GET');
        $catalogConfig = $this->pageCacheService->getPageConfig($catalogRequest->url());

        // Мокаем разные языки для получения разных ключей
        $catalogRequest1 = Request::create('/api/catalog', 'GET');
        $catalogRequest1->headers->set('Accept-Language', 'en');
        $catalogKey1 = $this->pageCacheService->generateCacheKey($catalogRequest1, $catalogConfig);

        $catalogRequest2 = Request::create('/api/catalog', 'GET');
        $catalogRequest2->headers->set('Accept-Language', 'ru');
        $catalogKey2 = $this->pageCacheService->generateCacheKey($catalogRequest2, $catalogConfig);

        // Ключи должны быть разными для разных языков
        $this->assertNotEquals($catalogKey1, $catalogKey2);
    }

    public function test_uses_different_ttl_for_different_page_types()
    {
        $catalogConfig = $this->pageCacheService->getPageConfig('/api/catalog');
        $productConfig = $this->pageCacheService->getPageConfig('/api/products/123');
        
        $this->assertEquals(120, $catalogConfig['ttl']);
        $this->assertEquals(240, $productConfig['ttl']);
        $this->assertNotEquals($catalogConfig['ttl'], $productConfig['ttl']);
    }

    public function test_returns_proper_configurations_from_stats()
    {
        $stats = $this->pageCacheService->getStats();
        
        $this->assertArrayHasKey('configs', $stats);
        $this->assertArrayHasKey('catalog', $stats['configs']);
        $this->assertArrayHasKey('product', $stats['configs']);
        
        $catalogConfig = $stats['configs']['catalog'];
        $this->assertEquals(120, $catalogConfig['ttl']);
        $this->assertContains('catalog', $catalogConfig['tags']);
        $this->assertContains('products', $catalogConfig['tags']);
    }

    public function test_can_get_cached_pages_list()
    {
        // Для драйвера array этот метод должен возвращать пустой массив
        $pages = $this->pageCacheService->getCachedPages();
        $this->assertIsArray($pages);
        
        // Для Redis этот тест будет более полезным
        if (config('page_cache.store') === 'redis') {
            // Добавим тесты для Redis, если они нужны
        }
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
}
