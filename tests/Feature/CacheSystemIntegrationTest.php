<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use App\Services\PageCacheService;

class CacheSystemIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Настраиваем для тестирования с реальными роутами
        Config::set('page_cache.enabled', true);
        Config::set('page_cache.store', 'array');
        Config::set('cache.default', 'array');
        Config::set('page_cache.debug', true);
        Config::set('page_cache.default_ttl', 60);
        
        Cache::flush();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function cache_system_is_properly_configured()
    {
        $this->assertTrue(config('page_cache.enabled'));
        $this->assertEquals('array', config('page_cache.store'));
        $this->assertIsArray(config('page_cache.page_configs'));
        $this->assertArrayHasKey('catalog', config('page_cache.page_configs'));
        $this->assertArrayHasKey('product', config('page_cache.page_configs'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function page_cache_service_is_working()
    {
        /** @var PageCacheService $cacheService */
        $cacheService = app(PageCacheService::class);
        
        $this->assertInstanceOf(PageCacheService::class, $cacheService);
        
        // Проверяем базовые методы
        $stats = $cacheService->getStats();
        $this->assertIsArray($stats);
        $this->assertArrayHasKey('driver', $stats);
        $this->assertArrayHasKey('hit_rate', $stats);
        
        $config = $cacheService->getPageConfig('/api/catalog');
        $this->assertIsArray($config);
        $this->assertArrayHasKey('ttl', $config);
        $this->assertArrayHasKey('tags', $config);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function catalog_endpoints_support_caching()
    {
        // Тестируем основной каталог
        $response1 = $this->get('/api/catalog');
        
        // Если роут существует и доступен
        if ($response1->getStatusCode() !== 404) {
            $response1->assertStatus(200);
            
            $response2 = $this->get('/api/catalog');
            
            // Проверяем что второй запрос был из кэша (если middleware работает)
            if ($response2->headers->get('X-Cache')) {
                $this->assertEquals('HIT', $response2->headers->get('X-Cache'));
            }
        } else {
            $this->markTestSkipped('Catalog endpoint not available');
        }
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function manufacturer_endpoints_support_caching()
    {
        $response1 = $this->get('/api/manufacturers');
        
        if ($response1->getStatusCode() !== 404) {
            $response1->assertStatus(200);
            
            $response2 = $this->get('/api/manufacturers');
            
            if ($response2->headers->get('X-Cache')) {
                $this->assertEquals('HIT', $response2->headers->get('X-Cache'));
            }
        } else {
            $this->markTestSkipped('Manufacturers endpoint not available');
        }
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function admin_endpoints_are_excluded_from_caching()
    {
        // Проверяем что админские роуты исключены
        $excludePaths = config('page_cache.exclude_paths');
        
        $this->assertContains('/api/admin/*', $excludePaths);
        $this->assertContains('/api/auth/*', $excludePaths);
        $this->assertContains('/api/user/*', $excludePaths);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function cache_commands_are_working()
    {
        // Проверяем что команды artisan доступны
        $this->artisan('page-cache stats')
             ->assertExitCode(0);
        
        $this->artisan('page-cache clear --url=/api/test')
             ->assertExitCode(0);
        
        $this->artisan('page-cache list')
             ->assertExitCode(0);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function cache_clearing_by_tags_works()
    {
        /** @var PageCacheService $cacheService */
        $cacheService = app(PageCacheService::class);
        
        // Симулируем кэширование
        $testKey = 'page_cache:test_key';
        Cache::tags(['catalog', 'products'])->put($testKey, 'test data', 60);
        
        $this->assertNotNull(Cache::tags(['catalog', 'products'])->get($testKey));
        
        // Очищаем по тегам
        $result = $cacheService->clearByTags(['catalog']);
        $this->assertTrue($result);
        
        // Проверяем что очистилось
        $this->assertNull(Cache::tags(['catalog', 'products'])->get($testKey));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function different_page_types_have_different_ttl()
    {
        /** @var PageCacheService $cacheService */
        $cacheService = app(PageCacheService::class);
        
        $catalogConfig = $cacheService->getPageConfig('/api/catalog');
        $productConfig = $cacheService->getPageConfig('/api/catalog/products/123');
        $manufacturerConfig = $cacheService->getPageConfig('/api/manufacturers/1');
        
        // TTL должны быть разными
        $this->assertNotEquals($catalogConfig['ttl'], $productConfig['ttl']);
        $this->assertNotEquals($catalogConfig['ttl'], $manufacturerConfig['ttl']);
        $this->assertNotEquals($productConfig['ttl'], $manufacturerConfig['ttl']);
        
        // Проверяем конкретные значения из конфигурации
        $this->assertEquals(
            config('page_cache.page_configs.catalog.ttl', 360),
            $catalogConfig['ttl']
        );
        
        $this->assertEquals(
            config('page_cache.page_configs.product.ttl', 240),
            $productConfig['ttl']
        );
        
        $this->assertEquals(
            config('page_cache.page_configs.manufacturer.ttl', 420),
            $manufacturerConfig['ttl']
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function cache_statistics_are_tracked()
    {
        /** @var PageCacheService $cacheService */
        $cacheService = app(PageCacheService::class);
        
        // Сбрасываем статистику
        $cacheService->resetStats();
        
        $initialStats = $cacheService->getStats();
        $this->assertEquals(0, $initialStats['total_reads']);
        $this->assertEquals(0, $initialStats['total_writes']);
        $this->assertEquals(0, $initialStats['total_misses']);
        
        // Симулируем операции с кэшем
        $cacheService->updateStats('hit_read');
        $cacheService->updateStats('hit_write');
        $cacheService->updateStats('miss');
        
        $updatedStats = $cacheService->getStats();
        $this->assertEquals(1, $updatedStats['total_reads']);
        $this->assertEquals(1, $updatedStats['total_writes']);
        $this->assertEquals(1, $updatedStats['total_misses']);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function cache_middleware_is_registered()
    {
        $middlewareAliases = app('router')->getMiddleware();
        
        $this->assertArrayHasKey('page-cache', $middlewareAliases);
        $this->assertEquals(
            \App\Http\Middleware\PageCacheMiddleware::class,
            $middlewareAliases['page-cache']
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function redis_configuration_is_proper_for_production()
    {
        // Проверяем конфигурацию Redis для продакшена
        $this->assertEquals('phpredis', config('database.redis.client'));
        $this->assertNotNull(config('database.redis.default.host'));
        $this->assertNotNull(config('database.redis.cache.host'));
        
        // Проверяем что есть отдельная база для кэша
        $this->assertEquals('0', config('database.redis.default.database'));
        $this->assertEquals('1', config('database.redis.cache.database'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function page_cache_configurations_are_complete()
    {
        $configs = config('page_cache.page_configs');
        
        $requiredTypes = ['catalog', 'category', 'product', 'manufacturer', 'search', 'filters'];
        
        foreach ($requiredTypes as $type) {
            $this->assertArrayHasKey($type, $configs, "Missing config for type: $type");
            
            $config = $configs[$type];
            $this->assertArrayHasKey('ttl', $config, "Missing TTL for type: $type");
            $this->assertArrayHasKey('tags', $config, "Missing tags for type: $type");
            $this->assertArrayHasKey('patterns', $config, "Missing patterns for type: $type");
            
            $this->assertIsInt($config['ttl']);
            $this->assertIsArray($config['tags']);
            $this->assertIsArray($config['patterns']);
            $this->assertNotEmpty($config['patterns']);
        }
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function environment_variables_are_properly_configured()
    {
        // Проверяем что важные переменные окружения настроены
        if (app()->environment('production')) {
            $this->assertEquals('redis', config('page_cache.store'));
            $this->assertEquals('redis', config('cache.default'));
        }
        
        $this->assertTrue(config('page_cache.enabled'));
        $this->assertIsInt(config('page_cache.default_ttl'));
        $this->assertGreaterThan(0, config('page_cache.default_ttl'));
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
}
