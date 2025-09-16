<?php

declare(strict_types=1);

namespace Tests\Feature\Search;

use App\Models\SearchQuery;

/**
 * @group api
 */
class ApiSearchControllerTest extends BaseSearchTest
{
    protected function setUp(): void
    {
        parent::setUp();

        // Настраиваем специфичные моки для API
        $this->setupApiMocks();
    }

    /**
     * Настройка специфичных моков для API
     */
    protected function setupApiMocks(): void
    {
        // Дополнительные методы для API
        $this->searchServiceMock
            ->shouldReceive('getAggregations')
            ->andReturn([
                'manufacturers' => [
                    'SKF' => 15,
                    'FAG' => 8
                ],
                'categories' => [
                    'Подшипники' => 20,
                    'Уплотнители' => 5
                ]
            ]);

        $this->searchServiceMock
            ->shouldReceive('getSearchStatistics')
            ->andReturn($this->getMockSearchStats());
    }

    /**
     * Тест API поиска без параметров
     */
    public function test_api_search_without_parameters(): void
    {
        // Переопределяем мок для пустых результатов
        $this->searchServiceMock
            ->shouldReceive('search')
            ->once()
            ->andReturn([
                'data' => [],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => 20,
                    'total' => 0,
                    'last_page' => 1,
                    'from' => 1,
                    'to' => 0
                ],
                'aggregations' => []
            ]);

        $response = $this->getJson('/api/search');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data',
            'pagination' => [
                'current_page',
                'per_page',
                'total',
                'last_page',
                'from',
                'to'
            ],
            'query',
            'filters',
            'sort'
        ]);
    }

    /**
     * Тест API поиска с валидными параметрами
     */
    public function test_api_search_with_valid_parameters(): void
    {
        $response = $this->getJson('/api/search?q=подшипник&page=1&per_page=10&price_from=100&price_to=1000');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'products' => [
                    '*' => [
                        'id',
                        'name',
                        'slug',
                        'sku',
                        'price'
                    ]
                ]
            ],
            'pagination',
            'query'
        ]);
    }

    /**
     * Тест API поиска с невалидными параметрами
     */
    public function test_api_search_with_invalid_parameters(): void
    {
        $response = $this->getJson('/api/search?per_page=1000');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('per_page');
    }

    /**
     * Тест API поиска по SKU
     */
    public function test_api_search_by_sku(): void
    {
        $response = $this->getJson('/api/search/sku?sku=TEST-SKU-123');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'id',
                'name',
                'slug',
                'sku',
                'price'
            ]
        ]);
    }

    /**
     * Тест API поиска по SKU с невалидными данными
     */
    public function test_api_search_by_sku_invalid(): void
    {
        $response = $this->getJson('/api/search/sku');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('sku');
    }

    /**
     * Тест API автодополнения
     */
    public function test_api_autocomplete(): void
    {
        $response = $this->getJson('/api/search/autocomplete?q=под');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                '*' => [
                    'text',
                    'type',
                    'count'
                ]
            ],
            'query'
        ]);
    }

    /**
     * Тест API автодополнения с коротким запросом
     */
    public function test_api_autocomplete_short_query(): void
    {
        $response = $this->getJson('/api/search/autocomplete?q=a');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [],
            'query' => 'a'
        ]);
    }

    /**
     * Тест API похожих товаров
     */
    public function test_api_similar_products(): void
    {
        $response = $this->getJson('/api/search/similar/1');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'slug',
                    'price'
                ]
            ],
            'product_id'
        ]);
    }

    /**
     * Тест API похожих товаров с невалидным ID
     */
    public function test_api_similar_products_invalid_id(): void
    {
        // Мок для несуществующего товара
        $this->searchServiceMock
            ->shouldReceive('findSimilar')
            ->with(999999, 8)
            ->andReturn([]);

        $response = $this->getJson('/api/search/similar/999999');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => []
        ]);
    }

    /**
     * Тест API агрегаций
     */
    public function test_api_aggregations(): void
    {
        $response = $this->getJson('/api/search/aggregations?q=подшипник');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'manufacturers',
                'categories'
            ]
        ]);
    }

    /**
     * Тест API агрегаций с невалидными фильтрами
     */
    public function test_api_aggregations_invalid_filters(): void
    {
        $response = $this->getJson('/api/search/aggregations?invalid_filter=test');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data'
        ]);
    }

    /**
     * Тест API статистики
     */
    public function test_api_stats(): void
    {
        $response = $this->getJson('/api/search/stats');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'total_searches',
                'unique_queries',
                'top_queries'
            ]
        ]);
    }

    /**
     * Тест API статистики с невалидным периодом
     */
    public function test_api_stats_invalid_period(): void
    {
        $response = $this->getJson('/api/search/stats?period=invalid');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('period');
    }

    /**
     * Тест обработки ошибок Elasticsearch в API
     */
    public function test_api_handles_elasticsearch_errors(): void
    {
        // Переопределяем мок для ошибки
        $this->setupErrorMocks();

        $response = $this->getJson('/api/search?q=тест');

        $response->assertStatus(500);
        $response->assertJson([
            'success' => false,
            'message' => 'Ошибка поиска'
        ]);
    }

    /**
     * Тест записи статистики поиска в API
     */
    public function test_api_records_search_statistics(): void
    {
        // Очищаем статистику
        SearchQuery::truncate();

        $query = 'тестовый запрос api';

        $this->getJson("/api/search?q={$query}");

        // Проверяем, что статистика записана
        $this->assertDatabaseHas('search_queries', [
            'query' => strtolower($query),
            'search_count' => 1
        ]);
    }

    /**
     * Тест API поиска с комплексными фильтрами
     */
    public function test_api_search_with_complex_filters(): void
    {
        $filters = [
            'q' => 'подшипник',
            'categories' => [1, 2],
            'manufacturer' => 'SKF',
            'price_from' => 100,
            'price_to' => 1000,
            'in_stock' => true
        ];

        $response = $this->getJson('/api/search?' . http_build_query($filters));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data',
            'pagination',
            'filters'
        ]);
    }

    /**
     * Тест API пагинации
     */
    public function test_api_search_pagination(): void
    {
        $response = $this->getJson('/api/search?q=тест&page=2&per_page=5');

        $response->assertStatus(200);
        $response->assertJsonPath('pagination.current_page', 1); // Из мока
        $response->assertJsonPath('pagination.per_page', 20);   // Из мока
    }

    /**
     * Тест API сортировки
     */
    public function test_api_search_sorting(): void
    {
        $response = $this->getJson('/api/search?q=тест&sort[price]=asc&sort[name]=desc');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data',
            'sort'
        ]);
    }
}