<?php

declare(strict_types=1);

namespace Tests\Unit\Search;

use App\Models\SearchQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Carbon\Carbon;

class SearchQueryModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--database' => 'testing']);
    }

    /**
     * Тест записи нового поискового запроса
     */
    public function test_record_new_query(): void
    {
        $query = 'новый тестовый запрос';
        $resultsCount = 5;
        $userIp = '192.168.1.1';
        $userAgent = 'Test User Agent';

        $searchQuery = SearchQuery::recordQuery($query, $resultsCount, $userIp, $userAgent);

        $this->assertInstanceOf(SearchQuery::class, $searchQuery);
        $this->assertEquals(strtolower($query), $searchQuery->query);
        $this->assertEquals(1, $searchQuery->search_count);
        $this->assertEquals($resultsCount, $searchQuery->results_count);
        $this->assertEquals($userIp, $searchQuery->user_ip);
        $this->assertEquals($userAgent, $searchQuery->user_agent);

        $this->assertDatabaseHas('search_queries', [
            'query' => strtolower($query),
            'search_count' => 1,
            'results_count' => $resultsCount
        ]);
    }

    /**
     * Тест обновления существующего поискового запроса
     */
    public function test_record_existing_query(): void
    {
        $query = 'существующий запрос';

        // Создаем первоначальную запись
        $firstRecord = SearchQuery::recordQuery($query, 3);
        $this->assertEquals(1, $firstRecord->search_count);

        // Записываем тот же запрос еще раз
        $secondRecord = SearchQuery::recordQuery($query, 5);

        $this->assertEquals($firstRecord->id, $secondRecord->id);
        $this->assertEquals(2, $secondRecord->search_count);
        $this->assertEquals(5, $secondRecord->results_count);

        // Проверяем, что в базе только одна запись
        $this->assertEquals(1, SearchQuery::where('query', strtolower($query))->count());
    }

    /**
     * Тест записи клика
     */
    public function test_record_click(): void
    {
        $searchQuery = SearchQuery::recordQuery('тест клика', 1);
        $this->assertEquals(0, $searchQuery->click_count);

        $searchQuery->recordClick();
        $this->assertEquals(1, $searchQuery->fresh()->click_count);

        $searchQuery->recordClick();
        $this->assertEquals(2, $searchQuery->fresh()->click_count);
    }

    /**
     * Тест получения популярных запросов
     */
    public function test_get_popular_queries(): void
    {
        // Создаем тестовые данные
        SearchQuery::create([
            'query' => 'популярный запрос 1',
            'search_count' => 10,
            'results_count' => 5,
            'last_searched_at' => now()
        ]);

        SearchQuery::create([
            'query' => 'популярный запрос 2',
            'search_count' => 8,
            'results_count' => 3,
            'last_searched_at' => now()
        ]);

        SearchQuery::create([
            'query' => 'старый запрос',
            'search_count' => 15,
            'results_count' => 10,
            'last_searched_at' => now()->subDays(40) // Старше 30 дней
        ]);

        SearchQuery::create([
            'query' => 'запрос без результатов',
            'search_count' => 5,
            'results_count' => 0,
            'last_searched_at' => now()
        ]);

        $popularQueries = SearchQuery::getPopularQueries(5, 30);

        $this->assertCount(2, $popularQueries);
        $this->assertContains('популярный запрос 1', $popularQueries);
        $this->assertContains('популярный запрос 2', $popularQueries);
        $this->assertNotContains('старый запрос', $popularQueries);
        $this->assertNotContains('запрос без результатов', $popularQueries);

        // Проверяем сортировку (по убыванию количества поисков)
        $this->assertEquals('популярный запрос 1', $popularQueries[0]);
        $this->assertEquals('популярный запрос 2', $popularQueries[1]);
    }

    /**
     * Тест получения запросов без результатов
     */
    public function test_get_queries_without_results(): void
    {
        // Создаем тестовые данные
        SearchQuery::create([
            'query' => 'запрос без результатов 1',
            'search_count' => 5,
            'results_count' => 0,
            'last_searched_at' => now()
        ]);

        SearchQuery::create([
            'query' => 'запрос без результатов 2',
            'search_count' => 3,
            'results_count' => 0,
            'last_searched_at' => now()
        ]);

        SearchQuery::create([
            'query' => 'одиночный запрос',
            'search_count' => 1,
            'results_count' => 0,
            'last_searched_at' => now()
        ]);

        SearchQuery::create([
            'query' => 'запрос с результатами',
            'search_count' => 10,
            'results_count' => 5,
            'last_searched_at' => now()
        ]);

        $queriesWithoutResults = SearchQuery::getQueriesWithoutResults(10);

        $this->assertCount(2, $queriesWithoutResults);

        $queries = collect($queriesWithoutResults)->pluck('query')->toArray();
        $this->assertContains('запрос без результатов 1', $queries);
        $this->assertContains('запрос без результатов 2', $queries);
        $this->assertNotContains('одиночный запрос', $queries); // search_count < 2
        $this->assertNotContains('запрос с результатами', $queries); // results_count > 0
    }

    /**
     * Тест получения статистики поиска
     */
    public function test_get_search_stats(): void
    {
        // Очищаем данные
        SearchQuery::truncate();

        // Создаем тестовые данные
        SearchQuery::create([
            'query' => 'успешный запрос 1',
            'search_count' => 3,
            'results_count' => 5,
            'click_count' => 2,
            'last_searched_at' => now()
        ]);

        SearchQuery::create([
            'query' => 'успешный запрос 2',
            'search_count' => 2,
            'results_count' => 3,
            'click_count' => 1,
            'last_searched_at' => now()
        ]);

        SearchQuery::create([
            'query' => 'неуспешный запрос',
            'search_count' => 1,
            'results_count' => 0,
            'click_count' => 0,
            'last_searched_at' => now()
        ]);

        SearchQuery::create([
            'query' => 'старый запрос',
            'search_count' => 10,
            'results_count' => 5,
            'click_count' => 3,
            'last_searched_at' => now()->subDays(40)
        ]);

        $stats = SearchQuery::getSearchStats(30);

        $this->assertIsArray($stats);
        $this->assertArrayHasKey('total_searches', $stats);
        $this->assertArrayHasKey('unique_queries', $stats);
        $this->assertArrayHasKey('successful_searches', $stats);
        $this->assertArrayHasKey('success_rate', $stats);
        $this->assertArrayHasKey('total_clicks', $stats);
        $this->assertArrayHasKey('click_through_rate', $stats);
        $this->assertArrayHasKey('period_days', $stats);

        $this->assertEquals(6, $stats['total_searches']); // 3 + 2 + 1
        $this->assertEquals(3, $stats['unique_queries']);
        $this->assertEquals(5, $stats['successful_searches']); // 3 + 2
        $this->assertEquals(83.33, $stats['success_rate']); // (5/6) * 100, округлено
        $this->assertEquals(3, $stats['total_clicks']); // 2 + 1 + 0
        $this->assertEquals(60, $stats['click_through_rate']); // (3/5) * 100
        $this->assertEquals(30, $stats['period_days']);
    }

    /**
     * Тест статистики с пустыми данными
     */
    public function test_get_search_stats_empty_data(): void
    {
        SearchQuery::truncate();

        $stats = SearchQuery::getSearchStats(30);

        $this->assertEquals(0, $stats['total_searches']);
        $this->assertEquals(0, $stats['unique_queries']);
        $this->assertEquals(0, $stats['successful_searches']);
        $this->assertEquals(0, $stats['success_rate']);
        $this->assertEquals(0, $stats['total_clicks']);
        $this->assertEquals(0, $stats['click_through_rate']);
    }

    /**
     * Тест нормализации запроса
     */
    public function test_query_normalization(): void
    {
        $originalQuery = '  ТЕСТОВЫЙ Запрос С Пробелами  ';
        $expectedNormalized = 'тестовый запрос с пробелами';

        $searchQuery = SearchQuery::recordQuery($originalQuery, 1);

        $this->assertEquals($expectedNormalized, $searchQuery->query);

        // Проверяем, что повторный запрос с другим регистром обновляет ту же запись
        $secondQuery = SearchQuery::recordQuery('тестовый ЗАПРОС с пробелами', 2);

        $this->assertEquals($searchQuery->id, $secondQuery->id);
        $this->assertEquals(2, $secondQuery->search_count);
    }

    /**
     * Тест типов данных и касты
     */
    public function test_data_types_and_casts(): void
    {
        $searchQuery = SearchQuery::create([
            'query' => 'тест типов',
            'search_count' => '5',
            'results_count' => '10',
            'click_count' => '3',
            'last_searched_at' => '2024-01-01 12:00:00'
        ]);

        $this->assertIsInt($searchQuery->search_count);
        $this->assertIsInt($searchQuery->results_count);
        $this->assertIsInt($searchQuery->click_count);
        $this->assertInstanceOf(Carbon::class, $searchQuery->last_searched_at);

        $this->assertEquals(5, $searchQuery->search_count);
        $this->assertEquals(10, $searchQuery->results_count);
        $this->assertEquals(3, $searchQuery->click_count);
    }

    /**
     * Тест лимитов для методов получения данных
     */
    public function test_query_limits(): void
    {
        // Создаем 15 популярных запросов
        for ($i = 1; $i <= 15; $i++) {
            SearchQuery::create([
                'query' => "популярный запрос {$i}",
                'search_count' => 16 - $i, // Чтобы сортировка была предсказуемой
                'results_count' => 1,
                'last_searched_at' => now()
            ]);
        }

        // Проверяем лимит для популярных запросов
        $popularQueries = SearchQuery::getPopularQueries(5);
        $this->assertCount(5, $popularQueries);

        $popularQueries = SearchQuery::getPopularQueries(10);
        $this->assertCount(10, $popularQueries);

        // Создаем запросы без результатов
        for ($i = 1; $i <= 10; $i++) {
            SearchQuery::create([
                'query' => "запрос без результатов {$i}",
                'search_count' => $i + 1, // > 1 чтобы попасть в выборку
                'results_count' => 0,
                'last_searched_at' => now()
            ]);
        }

        $queriesWithoutResults = SearchQuery::getQueriesWithoutResults(3);
        $this->assertCount(3, $queriesWithoutResults);
    }
}