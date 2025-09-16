<?php

declare(strict_types=1);

namespace Tests\Feature\Search;

use App\Models\SearchQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class ApiSearchControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--database' => 'testing']);
    }

    /**
     * Тест API поиска без параметров
     */
    public function test_api_search_without_parameters(): void
    {
        $response = $this->postJson('/api/search');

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
        $searchData = [
            'q' => 'подшипник',
            'page' => 1,
            'per_page' => 20,
            'filters' => [
                'price_from' => 100,
                'price_to' => 1000,
                'in_stock' => true
            ],
            'sort' => [
                'price' => 'asc'
            ]
        ];

        $response = $this->postJson('/api/search', $searchData);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'query' => 'подшипник',
            'filters' => $searchData['filters'],
            'sort' => $searchData['sort']
        ]);

        // Проверяем запись статистики
        $this->assertDatabaseHas('search_queries', [
            'query' => 'подшипник'
        ]);
    }

    /**
     * Тест API поиска с невалидными параметрами
     */
    public function test_api_search_with_invalid_parameters(): void
    {
        $invalidData = [
            'page' => -1,
            'per_page' => 1000,
            'filters' => [
                'price_from' => 'invalid',
                'categories' => 'not_array'
            ]
        ];

        $response = $this->postJson('/api/search', $invalidData);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['page', 'per_page', 'filters.price_from']);
    }

    /**
     * Тест API поиска по SKU
     */
    public function test_api_search_by_sku(): void
    {
        $sku = 'TEST-SKU-001';

        $response = $this->getJson("/api/search/sku?sku={$sku}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data'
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
        $query = 'под';

        $response = $this->getJson("/api/search/autocomplete?q={$query}&limit=5");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                '*' => [
                    'text',
                    'type'
                ]
            ],
            'query'
        ]);
        $response->assertJson([
            'success' => true,
            'query' => $query
        ]);
    }

    /**
     * Тест API автодополнения с коротким запросом
     */
    public function test_api_autocomplete_short_query(): void
    {
        $response = $this->getJson('/api/search/autocomplete?q=a');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('q');
    }

    /**
     * Тест API поиска похожих товаров
     */
    public function test_api_similar_products(): void
    {
        $productId = 1;

        $response = $this->getJson("/api/search/similar/{$productId}?limit=5");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data',
            'product_id'
        ]);
        $response->assertJson([
            'success' => true,
            'product_id' => $productId
        ]);
    }

    /**
     * Тест API похожих товаров с невалидным ID
     */
    public function test_api_similar_products_invalid_id(): void
    {
        $invalidData = [
            'limit' => 100
        ];

        $response = $this->getJson('/api/search/similar/1?' . http_build_query($invalidData));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('limit');
    }

    /**
     * Тест API агрегаций
     */
    public function test_api_aggregations(): void
    {
        $params = [
            'q' => 'подшипник',
            'filters' => [
                'price_from' => 100
            ]
        ];

        $response = $this->getJson('/api/search/aggregations?' . http_build_query($params));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data',
            'query',
            'filters'
        ]);
    }

    /**
     * Тест API агрегаций с невалидными фильтрами
     */
    public function test_api_aggregations_invalid_filters(): void
    {
        $invalidParams = [
            'filters' => [
                'price_from' => 'invalid_price',
                'category' => 'not_number'
            ]
        ];

        $response = $this->getJson('/api/search/aggregations?' . http_build_query($invalidParams));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['filters.price_from', 'filters.category']);
    }

    /**
     * Тест API статистики
     */
    public function test_api_stats(): void
    {
        // Создаем тестовые данные статистики
        SearchQuery::create([
            'query' => 'тестовый запрос',
            'search_count' => 5,
            'results_count' => 10,
            'click_count' => 2,
            'last_searched_at' => now()
        ]);

        $response = $this->getJson('/api/search/stats?period_days=30');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'statistics' => [
                    'total_searches',
                    'unique_queries',
                    'successful_searches',
                    'success_rate',
                    'total_clicks',
                    'click_through_rate',
                    'period_days'
                ],
                'popular_queries',
                'queries_without_results'
            ]
        ]);
    }

    /**
     * Тест API статистики с невалидным периодом
     */
    public function test_api_stats_invalid_period(): void
    {
        $response = $this->getJson('/api/search/stats?period_days=400');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('period_days');
    }

    /**
     * Тест обработки ошибок API
     */
    public function test_api_handles_elasticsearch_errors(): void
    {
        // Мокаем ошибку в сервисе поиска
        $this->mock(\App\Services\ProductSearchService::class, function ($mock) {
            $mock->shouldReceive('search')
                 ->andThrow(new \Exception('Connection failed'));
        });

        $response = $this->postJson('/api/search', ['q' => 'тест']);

        $response->assertStatus(500);
        $response->assertJson([
            'success' => false,
            'message' => 'Ошибка при выполнении поиска'
        ]);
    }

    /**
     * Тест записи статистики через API
     */
    public function test_api_records_search_statistics(): void
    {
        SearchQuery::truncate();

        $searchData = [
            'q' => 'api тестовый запрос',
            'page' => 1
        ];

        $this->postJson('/api/search', $searchData);

        $this->assertDatabaseHas('search_queries', [
            'query' => 'api тестовый запрос',
            'search_count' => 1
        ]);

        // Повторный запрос должен увеличить счетчик
        $this->postJson('/api/search', $searchData);

        $this->assertDatabaseHas('search_queries', [
            'query' => 'api тестовый запрос',
            'search_count' => 2
        ]);
    }

    /**
     * Тест фильтрации результатов API
     */
    public function test_api_search_with_complex_filters(): void
    {
        $searchData = [
            'q' => 'подшипник',
            'filters' => [
                'price_from' => 50,
                'price_to' => 500,
                'manufacturer' => 'TestBrand',
                'categories' => [1, 2, 3],
                'in_stock' => true,
                'is_featured' => false
            ]
        ];

        $response = $this->postJson('/api/search', $searchData);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'filters' => $searchData['filters']
        ]);
    }

    /**
     * Тест пагинации API
     */
    public function test_api_search_pagination(): void
    {
        $searchData = [
            'q' => 'товар',
            'page' => 2,
            'per_page' => 15
        ];

        $response = $this->postJson('/api/search', $searchData);

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'current_page' => 2,
            'per_page' => 15
        ]);
    }

    /**
     * Тест сортировки результатов API
     */
    public function test_api_search_sorting(): void
    {
        $searchData = [
            'q' => 'товар',
            'sort' => [
                'price' => 'desc',
                'name' => 'asc'
            ]
        ];

        $response = $this->postJson('/api/search', $searchData);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'sort' => $searchData['sort']
        ]);
    }
}