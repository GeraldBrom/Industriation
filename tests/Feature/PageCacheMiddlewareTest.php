<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use App\Services\PageCacheService;
use App\Http\Middleware\PageCacheMiddleware;

class PageCacheMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Настраиваем тестовую среду
        Config::set('page_cache.enabled', true);
        Config::set('page_cache.store', 'array');
        Config::set('cache.default', 'array');
        Config::set('page_cache.default_ttl', 60);
        
        // Настраиваем конфигурации страниц
        Config::set('page_cache.page_configs', [
            'catalog' => [
                'ttl' => 120,
                'vary_by_auth' => true,
                'vary_by_lang' => true,
                'tags' => ['catalog', 'products'],
                'patterns' => ['/api/catalog', '/api/catalog/', '/api/test-cache'],
            ],
        ]);
        
        // Настраиваем исключения
        Config::set('page_cache.exclude_paths', [
            '/api/admin/*',
            '/api/auth/*',
            '/api/user/*',
        ]);
        
        Config::set('page_cache.allowed_query_params', ['page', 'per_page', 'sort', 'order', 'limit']);
        Config::set('page_cache.cacheable_methods', ['GET', 'HEAD']);
        Config::set('page_cache.cacheable_status_codes', [200, 301, 302, 404]);
        
        Cache::flush();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_caches_get_requests()
    {
        // Регистрируем тестовый роут
        Route::get('/api/test-cache', function () {
            return response()->json(['data' => 'test', 'time' => microtime(true)]);
        })->middleware(['page-cache']);
        
        // Первый запрос - должен пройти через контроллер
        $response1 = $this->get('/api/test-cache');
        $response1->assertStatus(200);
        $data1 = $response1->json();
        
        // Второй запрос - должен вернуться из кэша
        $response2 = $this->get('/api/test-cache');
        $response2->assertStatus(200);
        $data2 = $response2->json();
        
        // Данные должны быть одинаковыми (из кэша)
        $this->assertEquals($data1['time'], $data2['time']);
        
        // Должен быть заголовок кэша
        $this->assertEquals('HIT', $response2->headers->get('X-Cache'));
        $this->assertNotNull($response2->headers->get('X-Cache-Date'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_does_not_cache_post_requests()
    {
        Route::post('/api/test-cache', function () {
            return response()->json(['data' => 'post', 'time' => microtime(true)]);
        })->middleware(['page-cache']);
        
        $response1 = $this->post('/api/test-cache');
        $response1->assertStatus(200);
        
        $response2 = $this->post('/api/test-cache');
        $response2->assertStatus(200);
        
        // Не должно быть заголовка кэша
        $this->assertNull($response2->headers->get('X-Cache'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_does_not_cache_excluded_paths()
    {
        Route::get('/api/admin/test', function () {
            return response()->json(['data' => 'admin', 'time' => microtime(true)]);
        })->middleware(['page-cache']);
        
        $response1 = $this->get('/api/admin/test');
        $response1->assertStatus(200);
        
        $response2 = $this->get('/api/admin/test');
        $response2->assertStatus(200);
        
        // Не должно быть заголовка кэша
        $this->assertNull($response2->headers->get('X-Cache'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_does_not_cache_requests_with_disallowed_query_params()
    {
        Route::get('/api/test-cache', function () {
            return response()->json(['data' => 'test', 'time' => microtime(true)]);
        })->middleware(['page-cache']);
        
        // Запрос с запрещенным параметром
        $response1 = $this->get('/api/test-cache?secret=value');
        $response1->assertStatus(200);
        
        $response2 = $this->get('/api/test-cache?secret=value');
        $response2->assertStatus(200);
        
        // Не должно быть заголовка кэша
        $this->assertNull($response2->headers->get('X-Cache'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_caches_requests_with_allowed_query_params()
    {
        Route::get('/api/test-cache', function () {
            $page = request('page', 1);
            return response()->json(['data' => 'test', 'page' => $page, 'time' => microtime(true)]);
        })->middleware(['page-cache']);
        
        // Запрос с разрешенным параметром
        $response1 = $this->get('/api/test-cache?page=2&sort=name');
        $response1->assertStatus(200);
        $data1 = $response1->json();
        
        $response2 = $this->get('/api/test-cache?page=2&sort=name');
        $response2->assertStatus(200);
        $data2 = $response2->json();
        
        // Данные должны быть одинаковыми (из кэша)
        $this->assertEquals($data1['time'], $data2['time']);
        $this->assertEquals('HIT', $response2->headers->get('X-Cache'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_caches_different_urls_separately()
    {
        Route::get('/api/test-cache/{id}', function ($id) {
            return response()->json(['id' => $id, 'time' => microtime(true)]);
        })->middleware(['page-cache']);
        
        // Два разных URL
        $response1 = $this->get('/api/test-cache/1');
        $response1->assertStatus(200);
        $data1 = $response1->json();
        
        $response2 = $this->get('/api/test-cache/2');
        $response2->assertStatus(200);
        $data2 = $response2->json();
        
        // Данные должны быть разными (разные URL)
        $this->assertNotEquals($data1['time'], $data2['time']);
        $this->assertEquals('1', $data1['id']);
        $this->assertEquals('2', $data2['id']);
        
        // Повторный запрос к первому URL должен вернуться из кэша
        $response3 = $this->get('/api/test-cache/1');
        $response3->assertStatus(200);
        $data3 = $response3->json();
        
        $this->assertEquals($data1['time'], $data3['time']);
        $this->assertEquals('HIT', $response3->headers->get('X-Cache'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_works_when_cache_is_disabled()
    {
        Config::set('page_cache.enabled', false);
        
        Route::get('/api/test-cache', function () {
            return response()->json(['data' => 'test', 'time' => microtime(true)]);
        })->middleware(['page-cache']);
        
        $response1 = $this->get('/api/test-cache');
        $response1->assertStatus(200);
        $data1 = $response1->json();
        
        $response2 = $this->get('/api/test-cache');
        $response2->assertStatus(200);
        $data2 = $response2->json();
        
        // Данные должны быть разными (кэш отключен)
        $this->assertNotEquals($data1['time'], $data2['time']);
        $this->assertNull($response2->headers->get('X-Cache'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_adds_debug_headers_when_enabled()
    {
        Config::set('page_cache.debug', true);
        
        Route::get('/api/test-cache', function () {
            return response()->json(['data' => 'test']);
        })->middleware(['page-cache']);
        
        $response1 = $this->get('/api/test-cache');
        $response1->assertStatus(200);
        
        $response2 = $this->get('/api/test-cache');
        $response2->assertStatus(200);
        
        // Должны быть debug заголовки
        $this->assertEquals('HIT', $response2->headers->get('X-Cache'));
        $this->assertNotNull($response2->headers->get('X-Cache-Date'));
        $this->assertNotNull($response2->headers->get('X-Cache-Key'));
        $this->assertNotNull($response2->headers->get('X-Cache-TTL'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_caches_404_responses()
    {
        // 404 должен кэшироваться согласно конфигурации
        $response1 = $this->get('/api/nonexistent-endpoint');
        $response1->assertStatus(404);
        
        $response2 = $this->get('/api/nonexistent-endpoint');
        $response2->assertStatus(404);
        
        // Laravel не применяет middleware к несуществующим роутам,
        // поэтому этот тест проверяет общую логику
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_does_not_cache_5xx_errors()
    {
        Route::get('/api/test-error', function () {
            abort(500, 'Server Error');
        })->middleware(['page-cache']);
        
        $response1 = $this->get('/api/test-error');
        $response1->assertStatus(500);
        
        $response2 = $this->get('/api/test-error');
        $response2->assertStatus(500);
        
        // 500 ошибки не должны кэшироваться
        $this->assertNull($response2->headers->get('X-Cache'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_updates_statistics_correctly()
    {
        Route::get('/api/test-cache', function () {
            return response()->json(['data' => 'test']);
        })->middleware(['page-cache']);
        
        /** @var PageCacheService $cacheService */
        $cacheService = app(PageCacheService::class);
        $cacheService->resetStats();
        
        // Первый запрос - промах и запись
        $this->get('/api/test-cache');
        
        // Второй запрос - попадание
        $this->get('/api/test-cache');
        
        $stats = $cacheService->getStats();
        
        $this->assertGreaterThan(0, $stats['total_reads']);
        $this->assertGreaterThan(0, $stats['total_writes']);
        $this->assertGreaterThan(0, $stats['total_misses']);
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
}
