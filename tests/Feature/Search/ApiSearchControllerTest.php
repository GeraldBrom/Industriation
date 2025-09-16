<?php

declare(strict_types=1);

namespace Tests\Feature\Search;

use App\Models\SearchQuery;
use App\Services\ProductSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Mockery;
use Illuminate\Support\Facades\Schema;

class ApiSearchControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    private $mockSearchService;

    protected function setUp(): void
    {
        parent::setUp();

        // Мокаем ProductSearchService для всех тестов
        $this->mockSearchService = Mockery::mock(ProductSearchService::class);
        $this->app->instance(ProductSearchService::class, $this->mockSearchService);

        // Создаем минимальную таблицу для SearchQuery в памяти если её ещё нет
        if (!Schema::hasTable('search_queries')) {
            Schema::create('search_queries', function ($table) {
                $table->id();
                $table->string('query');
                $table->integer('search_count')->default(1);
                $table->integer('results_count')->default(0);
                $table->integer('click_count')->default(0);
                $table->string('user_ip')->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('last_searched_at')->nullable();
                $table->timestamps();
            });
        }
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Тест API поиска без параметров
     */
    public function test_api_search_without_parameters(): void
    {
        // Настраиваем мок для возврата пустых результатов
        $this->mockSearchService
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

        // Настраиваем мок для возврата результатов поиска
        $this->mockSearchService
            ->shouldReceive('search')
            ->once()
            ->with('подшипник', $searchData['filters'], $searchData['sort'], 1, 20, false)
            ->andReturn([
                'data' => [
                    [
                        'id' => 1,
                        'name' => 'Подшипник тестовый',
                        'sku' => 'BEARING-001',
                        'price' => 500
                    ]
                ],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => 20,
                    'total' => 1,
                    'last_page' => 1,
                    'from' => 1,
                    'to' => 1
                ],
                'aggregations' => []
            ]);


        $response = $this->getJson('/api/search?' . http_build_query($searchData));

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

        // Мок не должен вызываться при ошибке валидации
        $this->mockSearchService->shouldNotReceive('search');

        $response = $this->getJson('/api/search?' . http_build_query($invalidData));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['page', 'per_page', 'filters.price_from']);
    }

    /**
     * Тест API поиска по SKU
     */
    public function test_api_search_by_sku(): void
    {
        $sku = 'TEST-SKU-001';

        // Настраиваем мок для возврата товара по SKU
        $this->mockSearchService
            ->shouldReceive('searchBySku')
            ->once()
            ->with($sku)
            ->andReturn([
                'id' => 1,
                'sku' => $sku,
                'name' => 'Тестовый товар',
                'price' => 1500
            ]);

        $response = $this->getJson("/api/search/sku?sku={$sku}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data'
        ]);
        $response->assertJson([
            'success' => true,
            'data' => [
                'sku' => $sku
            ]
        ]);
    }

    /**
     * Тест API поиска по SKU с невалидными данными
     */
    public function test_api_search_by_sku_invalid(): void
    {
        // Мок не должен вызываться при ошибке валидации
        $this->mockSearchService->shouldNotReceive('searchBySku');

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

        // Настраиваем мок для автодополнения
        $this->mockSearchService
            ->shouldReceive('autocomplete')
            ->once()
            ->with($query, 5)
            ->andReturn([
                [
                    'text' => 'подшипник',
                    'type' => 'product',
                    'sku' => 'BEARING-001',
                    'price' => 500
                ],
                [
                    'text' => 'подвеска',
                    'type' => 'category',
                    'sku' => null,
                    'price' => null
                ]
            ]);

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
        // Мок не должен вызываться при ошибке валидации
        $this->mockSearchService->shouldNotReceive('autocomplete');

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

        // Настраиваем мок для похожих товаров
        $this->mockSearchService
            ->shouldReceive('findSimilar')
            ->once()
            ->with($productId, 5)
            ->andReturn([
                [
                    'id' => 2,
                    'name' => 'Похожий товар 1',
                    'sku' => 'SIMILAR-001',
                    'price' => 600
                ],
                [
                    'id' => 3,
                    'name' => 'Похожий товар 2',
                    'sku' => 'SIMILAR-002',
                    'price' => 700
                ]
            ]);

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

        // Мок не должен вызываться при ошибке валидации
        $this->mockSearchService->shouldNotReceive('findSimilar');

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

        // Настраиваем мок для агрегаций
        $this->mockSearchService
            ->shouldReceive('getAggregations')
            ->once()
            ->with('подшипник', ['price_from' => 100])
            ->andReturn([
                'manufacturers' => [
                    'buckets' => [
                        ['key' => 'Brand1', 'doc_count' => 10],
                        ['key' => 'Brand2', 'doc_count' => 5]
                    ]
                ],
                'price_stats' => [
                    'min' => 100,
                    'max' => 5000,
                    'avg' => 1200
                ]
            ]);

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

        // Мок не должен вызываться при ошибке валидации
        $this->mockSearchService->shouldNotReceive('getAggregations');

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
        // Настраиваем мок для выбрасывания ошибки
        $this->mockSearchService
            ->shouldReceive('search')
            ->once()
            ->andThrow(new \Exception('Connection failed'));

        $response = $this->getJson('/api/search?q=тест');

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

        // Настраиваем мок для возврата результатов
        $this->mockSearchService
            ->shouldReceive('search')
            ->twice()
            ->andReturn([
                'data' => [],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => 20,
                    'total' => 5,
                    'last_page' => 1,
                    'from' => 1,
                    'to' => 5
                ],
                'aggregations' => []
            ]);

        $this->getJson('/api/search?' . http_build_query($searchData));

        $this->assertDatabaseHas('search_queries', [
            'query' => 'api тестовый запрос',
            'search_count' => 1
        ]);

        // Повторный запрос должен увеличить счетчик
        $this->getJson('/api/search?' . http_build_query($searchData));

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

        // Настраиваем мок для поиска с фильтрами
        $this->mockSearchService
            ->shouldReceive('search')
            ->once()
            ->with('подшипник', $searchData['filters'], [], 1, 20, false)
            ->andReturn([
                'data' => [
                    [
                        'id' => 1,
                        'name' => 'Подшипник TestBrand',
                        'sku' => 'TB-BEARING-001',
                        'price' => 250,
                        'manufacturer' => 'TestBrand'
                    ]
                ],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => 20,
                    'total' => 1,
                    'last_page' => 1,
                    'from' => 1,
                    'to' => 1
                ],
                'aggregations' => []
            ]);

        $response = $this->getJson('/api/search?' . http_build_query($searchData));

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

        // Настраиваем мок для пагинации
        $this->mockSearchService
            ->shouldReceive('search')
            ->once()
            ->with('товар', [], [], 2, 15, false)
            ->andReturn([
                'data' => [],
                'pagination' => [
                    'current_page' => 2,
                    'per_page' => 15,
                    'total' => 50,
                    'last_page' => 4,
                    'from' => 16,
                    'to' => 30
                ],
                'aggregations' => []
            ]);

        $response = $this->getJson('/api/search?' . http_build_query($searchData));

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

        // Настраиваем мок для сортировки
        $this->mockSearchService
            ->shouldReceive('search')
            ->once()
            ->with('товар', [], ['price' => 'desc', 'name' => 'asc'], 1, 20, false)
            ->andReturn([
                'data' => [
                    [
                        'id' => 1,
                        'name' => 'A-товар',
                        'price' => 2000
                    ],
                    [
                        'id' => 2,
                        'name' => 'B-товар',
                        'price' => 1500
                    ]
                ],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => 20,
                    'total' => 2,
                    'last_page' => 1,
                    'from' => 1,
                    'to' => 2
                ],
                'aggregations' => []
            ]);

        $response = $this->getJson('/api/search?' . http_build_query($searchData));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'sort' => $searchData['sort']
        ]);
    }
}