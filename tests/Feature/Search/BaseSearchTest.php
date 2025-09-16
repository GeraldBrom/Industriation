<?php

declare(strict_types=1);

namespace Tests\Feature\Search;

use App\Services\ProductSearchService;
use App\Models\SearchQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Mockery\MockInterface;

abstract class BaseSearchTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected ProductSearchService|MockInterface $searchServiceMock;

    protected function setUp(): void
    {
        parent::setUp();

        // Создаем тестовые данные
        $this->artisan('migrate', ['--database' => 'testing']);

        // Создаем мок сервиса поиска
        $this->searchServiceMock = $this->mock(ProductSearchService::class);
    }

    /**
     * Получить тестовые данные для поиска товаров
     */
    protected function getMockSearchResults(string $query = 'подшипник', int $total = 25): array
    {
        return [
            'data' => [
                'products' => $this->getMockProducts(10),
                'categories' => $this->getMockCategories(3)
            ],
            'pagination' => [
                'current_page' => 1,
                'per_page' => 20,
                'total' => $total,
                'last_page' => ceil($total / 20)
            ],
            'aggregations' => [
                'manufacturers' => [
                    'SKF' => 15,
                    'FAG' => 8,
                    'NSK' => 2
                ],
                'price_ranges' => [
                    '0-100' => 5,
                    '100-500' => 12,
                    '500-1000' => 6,
                    '1000+' => 2
                ]
            ]
        ];
    }

    /**
     * Получить тестовые товары
     */
    protected function getMockProducts(int $count = 10): array
    {
        $products = [];

        for ($i = 1; $i <= $count; $i++) {
            $products[] = [
                'id' => $i,
                'name' => "Тестовый товар {$i}",
                'slug' => "test-product-{$i}",
                'sku' => "TEST-SKU-{$i}",
                'price' => rand(100, 5000),
                'image' => "/images/product-{$i}.jpg",
                'in_stock' => rand(0, 1) === 1,
                'manufacturer' => ['SKF', 'FAG', 'NSK'][rand(0, 2)],
                'category_id' => rand(1, 5),
                'description' => "Описание тестового товара {$i}",
                'attributes' => [
                    'diameter' => rand(10, 100) . ' мм',
                    'weight' => rand(50, 500) . ' г'
                ]
            ];
        }

        return $products;
    }

    /**
     * Получить тестовые категории
     */
    protected function getMockCategories(int $count = 5): array
    {
        $categories = [];

        for ($i = 1; $i <= $count; $i++) {
            $categories[] = [
                'id' => $i,
                'name' => "Тестовая категория {$i}",
                'slug' => "test-category-{$i}",
                'products_count' => rand(10, 100)
            ];
        }

        return $categories;
    }

    /**
     * Получить тестовые данные для автодополнения
     */
    protected function getMockAutocompleteResults(string $query = 'под'): array
    {
        return [
            [
                'text' => 'подшипник',
                'type' => 'product',
                'count' => 150,
                'url' => null
            ],
            [
                'text' => 'подшипники шариковые',
                'type' => 'category',
                'count' => 85,
                'url' => '/catalog/ball-bearings'
            ],
            [
                'text' => 'подшипник SKF 6205',
                'type' => 'product',
                'count' => 1,
                'url' => '/skf-6205'
            ]
        ];
    }

    /**
     * Получить тестовые похожие товары
     */
    protected function getMockSimilarProducts(int $productId = 1, int $count = 8): array
    {
        return array_slice($this->getMockProducts($count), 0, $count);
    }

    /**
     * Получить тестовый товар для поиска по SKU
     */
    protected function getMockProductBySku(string $sku = 'TEST-SKU-123'): array
    {
        return [
            'id' => 1,
            'name' => 'Найденный товар по SKU',
            'slug' => 'found-product-by-sku',
            'sku' => $sku,
            'price' => 1500,
            'image' => '/images/found-product.jpg',
            'in_stock' => true,
            'manufacturer' => 'SKF',
            'category_id' => 1
        ];
    }

    /**
     * Получить тестовые статистические данные
     */
    protected function getMockSearchStats(string $period = '30d'): array
    {
        return [
            'total_searches' => 1250,
            'unique_queries' => 450,
            'top_queries' => [
                'подшипник' => 85,
                'уплотнитель' => 62,
                'ремень' => 43
            ],
            'searches_by_day' => [
                '2024-01-01' => 45,
                '2024-01-02' => 38,
                '2024-01-03' => 52
            ],
            'popular_categories' => [
                'Подшипники' => 180,
                'Уплотнители' => 95,
                'Ремни и цепи' => 67
            ]
        ];
    }

    /**
     * Настроить стандартные моки для поиска
     */
    protected function setupDefaultMocks(): void
    {
        // Мок для основного поиска - с различными вариантами ответов
        $this->searchServiceMock
            ->shouldReceive('search')
            ->byDefault()
            ->andReturn($this->getMockSearchResults());

        // Мок для автодополнения
        $this->searchServiceMock
            ->shouldReceive('autocomplete')
            ->byDefault()
            ->andReturn($this->getMockAutocompleteResults());

        // Мок для поиска по SKU - возвращает товар или null
        $this->searchServiceMock
            ->shouldReceive('searchBySku')
            ->with('TEST-SKU-123')
            ->andReturn($this->getMockProductBySku());

        $this->searchServiceMock
            ->shouldReceive('searchBySku')
            ->byDefault()
            ->andReturn(null);

        // Мок для похожих товаров
        $this->searchServiceMock
            ->shouldReceive('findSimilar')
            ->byDefault()
            ->andReturn($this->getMockSimilarProducts());
    }

    /**
     * Настроить мок для пустых результатов поиска
     */
    protected function setupEmptySearchMocks(): void
    {
        $this->searchServiceMock
            ->shouldReceive('search')
            ->andReturn([
                'data' => [
                    'products' => [],
                    'categories' => []
                ],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => 20,
                    'total' => 0,
                    'last_page' => 1
                ],
                'aggregations' => []
            ]);
    }

    /**
     * Настроить мок для ошибок Elasticsearch
     */
    protected function setupErrorMocks(): void
    {
        $this->searchServiceMock
            ->shouldReceive('search')
            ->andThrow(new \Exception('Elasticsearch connection failed'));
    }

    /**
     * Создать тестовые поисковые запросы в БД
     */
    protected function createTestSearchQueries(): void
    {
        SearchQuery::create([
            'query' => 'популярный запрос 1',
            'search_count' => 10,
            'results_count' => 5,
            'last_searched_at' => now()
        ]);

        SearchQuery::create([
            'query' => 'популярный запрос 2',
            'search_count' => 5,
            'results_count' => 3,
            'last_searched_at' => now()
        ]);
    }

    protected function tearDown(): void
    {
        // Очищаем моки
        \Mockery::close();
        parent::tearDown();
    }
}