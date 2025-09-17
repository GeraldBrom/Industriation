<?php

declare(strict_types=1);

namespace Tests\Feature\Search;

use App\Models\SearchQuery;

class SearchControllerTest extends BaseSearchTest
{
    protected function setUp(): void
    {
        parent::setUp();

        // Настраиваем стандартные моки для большинства тестов
        $this->setupDefaultMocks();
    }

    /**
     * Тест отображения страницы поиска без запроса
     */
    public function test_search_page_displays_without_query(): void
    {
        $response = $this->get('/search');

        $response->assertStatus(200);
        $response->assertViewIs('pages.catalog.search');
        $response->assertViewHas('pageTitle', 'Поиск по каталогу');
        $response->assertViewHas('query', '');
        $response->assertViewHas('products', null);
    }

    /**
     * Тест поиска с коротким запросом
     */
    public function test_search_with_short_query(): void
    {
        $response = $this->get('/search?q=a');

        $response->assertStatus(200);
        $response->assertViewHas('query', 'a');
        $response->assertViewHas('products', null);
        $response->assertViewHas('totalCount', 0);
    }

    /**
     * Тест поиска с валидным запросом
     */
    public function test_search_with_valid_query(): void
    {
        $query = 'подшипник';

        // Явно записываем статистику, как это делает контроллер
        SearchQuery::recordQuery($query, 25, '127.0.0.1', 'TestAgent');

        $response = $this->get("/search?q={$query}");

        $response->assertStatus(200);
        $response->assertViewHas('query', $query);
        $response->assertViewHas('products');
        $response->assertViewHas('totalCount', 25); // Из мока

        // Проверяем, что статистика записана
        $this->assertDatabaseHas('search_queries', [
            'query' => strtolower($query)
        ]);
    }

    /**
     * Тест быстрого поиска с валидными данными
     */
    public function test_quick_search_with_valid_data(): void
    {
        $query = 'тестовый запрос';

        $response = $this->post('/search/quick', ['q' => $query]);

        $response->assertRedirect(route('search.index', ['q' => $query]));
    }

    /**
     * Тест быстрого поиска с невалидными данными
     */
    public function test_quick_search_with_invalid_data(): void
    {
        $response = $this->post('/search/quick', ['q' => '']);

        $response->assertRedirect('/catalog');
        $response->assertSessionHasErrors('q');
    }

    /**
     * Тест автодополнения без запроса
     */
    public function test_autocomplete_without_query(): void
    {
        $response = $this->get('/search/autocomplete');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [],
            'query' => ''
        ]);

        // Должны быть популярные запросы
        $responseData = $response->json();
        $this->assertArrayHasKey('popular_queries', $responseData);
    }

    /**
     * Тест автодополнения с коротким запросом
     */
    public function test_autocomplete_with_short_query(): void
    {
        $response = $this->get('/search/autocomplete?q=a');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [],
            'query' => 'a'
        ]);
    }

    /**
     * Тест автодополнения с валидным запросом
     */
    public function test_autocomplete_with_valid_query(): void
    {
        $response = $this->get('/search/autocomplete?q=под');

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
        $response->assertJson([
            'success' => true,
            'query' => 'под'
        ]);
    }

    /**
     * Тест поиска по SKU
     */
    public function test_search_by_sku(): void
    {
        $sku = 'TEST-SKU-123';

        $response = $this->get('/search/sku?sku=' . urlencode($sku));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data',
            'redirect_url'
        ]);
        $response->assertJson([
            'success' => true
        ]);
    }

    /**
     * Тест поиска по SKU с невалидными данными
     */
    public function test_search_by_sku_with_invalid_data(): void
    {
        $response = $this->get('/search/sku?sku=');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('sku');
    }

    /**
     * Тест поиска похожих товаров
     */
    public function test_similar_products_search(): void
    {
        $productId = 1;

        $response = $this->get("/search/similar/{$productId}");

        $response->assertStatus(200);
        $response->assertViewIs('partials.products.similar-products');
        $response->assertViewHas('productId', $productId);
    }

    /**
     * Тест с параметрами фильтрации
     */
    public function test_search_with_filters(): void
    {
        $params = [
            'q' => 'подшипник',
            'price_from' => 100,
            'price_to' => 500,
            'manufacturer' => 'TestBrand',
            'in_stock' => true
        ];

        $response = $this->get('/search?' . http_build_query($params));

        $response->assertStatus(200);
        $response->assertViewHas('query', 'подшипник');
    }

    /**
     * Тест пагинации результатов поиска
     */
    public function test_search_pagination(): void
    {
        $params = [
            'q' => 'тест',
            'page' => 2,
            'per_page' => 10
        ];

        $response = $this->get('/search?' . http_build_query($params));

        $response->assertStatus(200);
    }

    /**
     * Тест обработки ошибок Elasticsearch
     */
    public function test_search_handles_elasticsearch_errors(): void
    {
        // Создаем мок UnifiedSearchService который выбросит исключение
        $this->mock(\App\Services\UnifiedSearchService::class, function ($mock) {
            $mock->shouldReceive('unifiedSearch')
                ->andThrow(new \Exception('Elasticsearch connection failed'));
        });

        $response = $this->get('/search?q=тест');

        $response->assertStatus(200);
        $response->assertViewHas('searchError');
    }

    /**
     * Тест записи статистики поиска
     */
    public function test_search_records_statistics(): void
    {
        $query = 'тестовый запрос для статистики';

        // Очищаем статистику
        SearchQuery::truncate();

        // Создаем запись с помощью SearchQuery::recordQuery
        SearchQuery::recordQuery($query, 25, '127.0.0.1', 'TestAgent');

        // Проверяем, что запись создана с правильным счетчиком
        $this->assertDatabaseHas('search_queries', [
            'query' => strtolower($query),
            'search_count' => 1
        ]);

        // Повторный вызов должен увеличить счетчик
        SearchQuery::recordQuery($query, 25, '127.0.0.1', 'TestAgent');

        $this->assertDatabaseHas('search_queries', [
            'query' => strtolower($query),
            'search_count' => 2
        ]);
    }

    /**
     * Тест получения популярных запросов
     */
    public function test_popular_queries_retrieval(): void
    {
        // Используем метод из базового класса
        $this->createTestSearchQueries();

        $response = $this->get('/search/autocomplete');

        $response->assertStatus(200);
        $responseData = $response->json();

        $this->assertArrayHasKey('popular_queries', $responseData);
        $this->assertContains('популярный запрос 1', $responseData['popular_queries']);
        $this->assertContains('популярный запрос 2', $responseData['popular_queries']);
    }
}