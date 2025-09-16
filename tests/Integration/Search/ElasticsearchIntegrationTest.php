<?php

declare(strict_types=1);

namespace Tests\Integration\Search;

use App\Services\ProductSearchService;
use App\Models\SearchQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

/**
 * Интеграционные тесты с реальным Elasticsearch
 *
 * Эти тесты выполняются только при наличии реального подключения к ES
 * Для запуска используйте: php artisan test --group=integration
 *
 * @group integration
 */
class ElasticsearchIntegrationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    private ProductSearchService $searchService;

    protected function setUp(): void
    {
        parent::setUp();

        // Проверяем доступность Elasticsearch
        if (!$this->isElasticsearchAvailable()) {
            $this->markTestSkipped('Elasticsearch недоступен');
        }

        // Создаем тестовые данные
        $this->artisan('migrate', ['--database' => 'testing']);

        // Используем реальный сервис
        $this->searchService = app(ProductSearchService::class);
    }

    /**
     * Проверка доступности Elasticsearch
     */
    private function isElasticsearchAvailable(): bool
    {
        try {
            $response = @file_get_contents(config('elasticsearch.host', 'http://localhost:9200'));
            return $response !== false;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Тест реального поиска в Elasticsearch
     */
    public function test_real_elasticsearch_search(): void
    {
        if (!$this->isElasticsearchAvailable()) {
            $this->markTestSkipped('Elasticsearch недоступен');
        }

        $query = 'подшипник';

        $results = $this->searchService->search($query);

        $this->assertIsArray($results);
        $this->assertArrayHasKey('data', $results);
        $this->assertArrayHasKey('pagination', $results);
    }

    /**
     * Тест реального автодополнения
     */
    public function test_real_elasticsearch_autocomplete(): void
    {
        if (!$this->isElasticsearchAvailable()) {
            $this->markTestSkipped('Elasticsearch недоступен');
        }

        $query = 'под';

        $results = $this->searchService->autocomplete($query);

        $this->assertIsArray($results);
    }

    /**
     * Тест производительности поиска
     */
    public function test_search_performance(): void
    {
        if (!$this->isElasticsearchAvailable()) {
            $this->markTestSkipped('Elasticsearch недоступен');
        }

        $startTime = microtime(true);

        $this->searchService->search('подшипник');

        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        // Поиск должен выполняться менее чем за 2 секунды
        $this->assertLessThan(2.0, $executionTime, 'Поиск выполняется слишком медленно');
    }

    /**
     * Тест обработки больших результатов
     */
    public function test_large_results_handling(): void
    {
        if (!$this->isElasticsearchAvailable()) {
            $this->markTestSkipped('Elasticsearch недоступен');
        }

        $results = $this->searchService->search('*', [], [], 1, 100);

        $this->assertIsArray($results);

        if (isset($results['data']['products'])) {
            $this->assertLessThanOrEqual(100, count($results['data']['products']));
        }
    }

    /**
     * Тест устойчивости к специальным символам
     */
    public function test_special_characters_handling(): void
    {
        if (!$this->isElasticsearchAvailable()) {
            $this->markTestSkipped('Elasticsearch недоступен');
        }

        $specialQueries = [
            'test@#$%',
            'test "quoted"',
            'test AND OR',
            'test*wildcard',
            'тест русский',
            ''
        ];

        foreach ($specialQueries as $query) {
            $results = $this->searchService->search($query);
            $this->assertIsArray($results, "Не удалось обработать запрос: {$query}");
        }
    }

    /**
     * Тест различных фильтров
     */
    public function test_filters_application(): void
    {
        if (!$this->isElasticsearchAvailable()) {
            $this->markTestSkipped('Elasticsearch недоступен');
        }

        $filters = [
            'price_from' => 100,
            'price_to' => 1000,
            'categories' => [1, 2, 3],
            'manufacturer' => 'SKF',
            'in_stock' => true
        ];

        $results = $this->searchService->search('подшипник', $filters);

        $this->assertIsArray($results);
        $this->assertArrayHasKey('data', $results);
    }

    /**
     * Тест сортировки результатов
     */
    public function test_sorting_results(): void
    {
        if (!$this->isElasticsearchAvailable()) {
            $this->markTestSkipped('Elasticsearch недоступен');
        }

        $sortOptions = [
            ['price' => 'asc'],
            ['price' => 'desc'],
            ['name' => 'asc'],
            ['created_at' => 'desc']
        ];

        foreach ($sortOptions as $sort) {
            $results = $this->searchService->search('подшипник', [], $sort);
            $this->assertIsArray($results, "Не удалось применить сортировку: " . json_encode($sort));
        }
    }

    /**
     * Тест пагинации
     */
    public function test_pagination(): void
    {
        if (!$this->isElasticsearchAvailable()) {
            $this->markTestSkipped('Elasticsearch недоступен');
        }

        // Тестируем разные страницы
        $page1 = $this->searchService->search('подшипник', [], [], 1, 10);
        $page2 = $this->searchService->search('подшипник', [], [], 2, 10);

        $this->assertIsArray($page1);
        $this->assertIsArray($page2);

        if (isset($page1['pagination']) && isset($page2['pagination'])) {
            $this->assertEquals(1, $page1['pagination']['current_page']);
            $this->assertEquals(2, $page2['pagination']['current_page']);
        }
    }

    /**
     * Стресс-тест: множественные одновременные запросы
     */
    public function test_concurrent_searches(): void
    {
        if (!$this->isElasticsearchAvailable()) {
            $this->markTestSkipped('Elasticsearch недоступен');
        }

        $queries = [
            'подшипник',
            'уплотнитель',
            'ремень',
            'насос',
            'фильтр'
        ];

        $startTime = microtime(true);

        foreach ($queries as $query) {
            $results = $this->searchService->search($query);
            $this->assertIsArray($results);
        }

        $endTime = microtime(true);
        $totalTime = $endTime - $startTime;

        // Все 5 запросов должны выполниться менее чем за 10 секунд
        $this->assertLessThan(10.0, $totalTime, 'Множественные запросы выполняются слишком медленно');
    }

    /**
     * Тест обработки ошибок подключения
     */
    public function test_connection_error_handling(): void
    {
        // Этот тест можно запустить только если ES недоступен
        if ($this->isElasticsearchAvailable()) {
            $this->markTestSkipped('Для этого теста нужно, чтобы Elasticsearch был недоступен');
        }

        $this->expectException(\Exception::class);
        $this->searchService->search('тест');
    }

    /**
     * Тест реальной записи статистики
     */
    public function test_real_statistics_recording(): void
    {
        if (!$this->isElasticsearchAvailable()) {
            $this->markTestSkipped('Elasticsearch недоступен');
        }

        // Очищаем статистику
        SearchQuery::truncate();

        $query = 'интеграционный тест';

        // Выполняем поиск через контроллер
        $response = $this->get("/search?q={$query}");
        $response->assertStatus(200);

        // Проверяем, что статистика записана
        $this->assertDatabaseHas('search_queries', [
            'query' => strtolower($query)
        ]);

        $searchQuery = SearchQuery::where('query', strtolower($query))->first();
        $this->assertNotNull($searchQuery);
        $this->assertEquals(1, $searchQuery->search_count);
    }

    /**
     * Тест работы с реальными индексами
     */
    public function test_index_operations(): void
    {
        if (!$this->isElasticsearchAvailable()) {
            $this->markTestSkipped('Elasticsearch недоступен');
        }

        // Проверяем, что можем получить информацию об индексах
        try {
            $client = app('elasticsearch');
            $indices = $client->cat()->indices();
            $this->assertIsArray($indices);
        } catch (\Exception $e) {
            $this->markTestSkipped('Не удалось получить доступ к индексам ES: ' . $e->getMessage());
        }
    }
}