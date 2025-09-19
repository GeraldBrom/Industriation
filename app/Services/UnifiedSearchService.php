<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SearchQuery;
use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class UnifiedSearchService
{
    private ProductSearchService $productSearch;
    private CategorySearchService $categorySearch;

    public function __construct(ProductSearchService $productSearch, CategorySearchService $categorySearch)
    {
        $this->productSearch = $productSearch;
        $this->categorySearch = $categorySearch;
    }

    /**
     * Единый метод поиска для API и веб-интерфейса
     */
    public function unifiedSearch(
        string $query,
        array $filters = [],
        array $sort = [],
        int $page = 1,
        int $perPage = 20,
        bool $includeInactive = false,
        string $context = 'web' // 'web' или 'api'
    ): array {
        try {
            // Используем оптимизированный поиск для всех запросов
            $results = $this->productSearch->search(
                $query,
                $filters,
                $sort,
                $page,
                $perPage,
                $includeInactive
            );

            // Записываем статистику поиска если есть запрос
            if (!empty($query)) {
                $this->recordSearchQuery($query, $results, $context);
            }

            return $this->formatResultsForContext($results, $context, $query, $filters, $sort);

        } catch (\Exception $e) {
            Log::error('Ошибка унифицированного поиска', [
                'query' => $query,
                'filters' => $filters,
                'context' => $context,
                'error' => $e->getMessage()
            ]);

            return $this->getErrorResponse($e->getMessage(), $context);
        }
    }

    /**
     * Поиск по категориям
     */
    public function searchCategories(
        string $query,
        array $filters = [],
        array $sort = [],
        int $page = 1,
        int $perPage = 20,
        bool $includeInactive = false,
        string $context = 'web'
    ): array {
        try {
            $results = $this->categorySearch->search(
                $query,
                $filters,
                $sort,
                $page,
                $perPage,
                $includeInactive
            );

            return $this->formatCategoryResultsForContext($results, $context, $query, $filters, $sort);

        } catch (\Exception $e) {
            Log::error('Ошибка поиска по категориям', [
                'query' => $query,
                'filters' => $filters,
                'context' => $context,
                'error' => $e->getMessage()
            ]);

            return $this->getErrorResponse($e->getMessage(), $context);
        }
    }

    /**
     * Комбинированный поиск (товары + категории)
     */
    public function combinedSearch(
        string $query,
        array $filters = [],
        array $sort = [],
        int $page = 1,
        int $perPage = 20,
        bool $includeInactive = false,
        string $context = 'web',
        int $categoriesLimit = 5
    ): array {
        try {
            // Поиск товаров
            $productResults = $this->productSearch->search(
                $query,
                $filters,
                $sort,
                $page,
                $perPage,
                $includeInactive
            );

            // Поиск категорий (только первые несколько)
            $categoryResults = $this->categorySearch->search(
                $query,
                [],
                [],
                1,
                $categoriesLimit,
                $includeInactive
            );

            return [
                'success' => true,
                'products' => $this->formatResultsForContext($productResults, $context, $query, $filters, $sort),
                'categories' => $this->formatCategoryResultsForContext($categoryResults, $context, $query, [], [])
            ];

        } catch (\Exception $e) {
            Log::error('Ошибка комбинированного поиска', [
                'query' => $query,
                'context' => $context,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'products' => $this->getErrorResponse($e->getMessage(), $context),
                'categories' => ['data' => [], 'pagination' => ['total' => 0]]
            ];
        }
    }

    /**
     * Быстрый поиск по SKU (унифицированный)
     */
    public function quickSearchBySku(string $sku, string $context = 'web'): ?array
    {
        try {
            $product = $this->productSearch->searchBySku($sku);

            if ($product && $context === 'web') {
                // Для веб-интерфейса добавляем URL редиректа
                $product['redirect_url'] = $this->generateProductUrl($product);
            }

            return $product;

        } catch (\Exception $e) {
            Log::error('Ошибка быстрого поиска по SKU', [
                'sku' => $sku,
                'context' => $context,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Унифицированное автодополнение
     */
    public function unifiedAutocomplete(
        string $query,
        int $limit = 10,
        bool $includePopular = true,
        bool $includeCategories = true,
        string $context = 'web'
    ): array {
        try {
            $minLength = config('search.autocomplete.min_length', 4);

            // Если запрос пустой, возвращаем популярные запросы и категории
            if (empty($query)) {
                return [
                    'success' => true,
                    'data' => [],
                    'popular_queries' => $includePopular ? $this->getPopularQueries() : [],
                    'popular_categories' => $includeCategories ? $this->getPopularCategories($context) : [],
                    'query' => $query
                ];
            }

            if (strlen($query) < $minLength) {
                return [
                    'success' => true,
                    'data' => [],
                    'query' => $query,
                    'min_length' => $minLength
                ];
            }

            $productSuggestions = $this->productSearch->autocomplete($query, $limit);
            $categorySuggestions = [];

            if ($includeCategories) {
                $categorySuggestions = $this->categorySearch->autocomplete($query, min(5, $limit));
            }

            // Объединяем и форматируем результаты
            $allSuggestions = array_merge($productSuggestions, $categorySuggestions);
            $formattedSuggestions = $this->formatAutocompleteForContext($allSuggestions, $context);

            return [
                'success' => true,
                'data' => $formattedSuggestions,
                'query' => $query
            ];

        } catch (\Exception $e) {
            Log::error('Ошибка автодополнения', [
                'query' => $query,
                'context' => $context,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Ошибка при получении автодополнения',
                'error' => config('app.debug') ? $e->getMessage() : 'Внутренняя ошибка сервера'
            ];
        }
    }

    /**
     * Поиск похожих товаров (унифицированный)
     */
    public function findSimilarProducts(int $productId, int $limit = 5, string $context = 'web'): array
    {
        try {
            $similarProducts = $this->productSearch->findSimilar($productId, $limit);

            return [
                'success' => true,
                'data' => $similarProducts,
                'product_id' => $productId
            ];

        } catch (\Exception $e) {
            Log::error('Ошибка поиска похожих товаров', [
                'product_id' => $productId,
                'context' => $context,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Ошибка при поиске похожих товаров',
                'error' => config('app.debug') ? $e->getMessage() : 'Внутренняя ошибка сервера'
            ];
        }
    }

    /**
     * Получение агрегаций для фильтров
     */
    public function getSearchAggregations(
        string $query = '',
        array $filters = [],
        string $context = 'web'
    ): array {
        try {
            $aggregations = $this->productSearch->getAggregations($query, $filters);

            return [
                'success' => true,
                'data' => $aggregations,
                'query' => $query,
                'filters' => $filters
            ];

        } catch (\Exception $e) {
            Log::error('Ошибка получения агрегаций', [
                'query' => $query,
                'filters' => $filters,
                'context' => $context,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Ошибка при получении агрегаций',
                'error' => config('app.debug') ? $e->getMessage() : 'Внутренняя ошибка сервера'
            ];
        }
    }

    /**
     * Форматирование результатов для контекста
     */
    private function formatResultsForContext(array $results, string $context, string $query, array $filters, array $sort): array
    {
        if ($context === 'api') {
            return [
                'success' => true,
                'data' => $results['data'],
                'pagination' => $results['pagination'],
                'aggregations' => $results['aggregations'] ?? null,
                'has_more_results' => $results['has_more_results'] ?? false,
                'actual_total' => $results['actual_total'] ?? ($results['pagination']['total'] ?? 0),
                'search_limit' => $results['search_limit'] ?? config('search.results.max_results_limit', 1000),
                'query' => $query,
                'filters' => $filters,
                'sort' => $sort
            ];
        }

        // Для веб-интерфейса возвращаем структуру как есть
        return $results;
    }

    /**
     * Форматирование результатов поиска категорий для контекста
     */
    private function formatCategoryResultsForContext(array $results, string $context, string $query, array $filters, array $sort): array
    {
        if ($context === 'api') {
            return [
                'success' => true,
                'data' => $results['data'],
                'pagination' => $results['pagination'],
                'query' => $query,
                'filters' => $filters,
                'sort' => $sort
            ];
        }

        // Для веб-интерфейса возвращаем структуру как есть
        return $results;
    }

    /**
     * Форматирование автодополнения для контекста
     */
    private function formatAutocompleteForContext(array $suggestions, string $context): array
    {
        if ($context === 'api') {
            return $suggestions; // API возвращает как есть
        }

        // Для веб-интерфейса дополнительная обработка
        return collect($suggestions)->map(function ($suggestion) {
            return [
                'text' => $suggestion['text'] ?? $suggestion['name'] ?? '',
                'type' => $this->mapSuggestionType($suggestion['type'] ?? 'product'),
                'count' => $suggestion['count'] ?? null,
                'url' => $suggestion['url'] ?? null,
                'category_id' => $suggestion['category_id'] ?? null,
                'sku' => $suggestion['sku'] ?? null,
                'price' => $suggestion['price'] ?? null,
                'image' => $suggestion['image'] ?? null,
            ];
        })->values()->toArray();
    }

    /**
     * Запись статистики поисковых запросов
     */
    private function recordSearchQuery(string $query, array $results, string $context): void
    {
        try {
            $totalResults = (int) ($results['pagination']['total'] ?? 0);

            SearchQuery::recordQuery(
                $query,
                $totalResults,
                request()->ip() ?? 'unknown',
                request()->userAgent() ?? 'unknown'
            );

        } catch (\Exception $e) {
            Log::warning('Не удалось записать статистику поиска', [
                'query' => $query,
                'context' => $context,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Получить популярные поисковые запросы
     */
    private function getPopularQueries(): array
    {
        $popularQueries = SearchQuery::getPopularQueries(8, 30);

        if (empty($popularQueries)) {
            return [
                'подшипники', 'уплотнители', 'ремни', 'цепи',
                'фильтры', 'насосы', 'клапаны', 'муфты'
            ];
        }

        return $popularQueries;
    }

    /**
     * Получить популярные категории
     */
    private function getPopularCategories(string $context = 'web'): array
    {
        try {
            $popularCategories = $this->categorySearch->getPopularCategories(6);

            return collect($popularCategories)->map(function ($category) use ($context) {
                $result = [
                    'id' => $category['id'],
                    'name' => $category['name'],
                    'count' => $category['products_count'] ?? 0
                ];

                if ($context === 'web') {
                    $result['url'] = route('catalog.category', ['slug' => $category['slug']]);
                }

                return $result;
            })->toArray();

        } catch (\Exception $e) {
            Log::warning('Ошибка получения популярных категорий', [
                'context' => $context,
                'error' => $e->getMessage()
            ]);

            // Возвращаем заглушку в случае ошибки
            return [
                ['id' => 1, 'name' => 'Подшипники', 'count' => 1250],
                ['id' => 2, 'name' => 'Уплотнители', 'count' => 890],
                ['id' => 3, 'name' => 'Ремни и цепи', 'count' => 650],
                ['id' => 4, 'name' => 'Фильтры', 'count' => 420],
                ['id' => 5, 'name' => 'Насосы', 'count' => 350],
                ['id' => 6, 'name' => 'Клапаны', 'count' => 280]
            ];
        }
    }

    /**
     * Преобразование типа подсказки
     */
    private function mapSuggestionType(string $type): string
    {
        $typeMap = [
            'product' => 'product',
            'товар' => 'product',
            'category' => 'category',
            'категория' => 'category',
            'brand' => 'brand',
            'бренд' => 'brand',
            'manufacturer' => 'brand',
            'производитель' => 'brand'
        ];

        return $typeMap[strtolower($type)] ?? 'product';
    }

    /**
     * Генерация URL для товара
     */
    private function generateProductUrl(array $product): ?string
    {
        if (empty($product['id'])) {
            return null;
        }

        try {
            if (!empty($product['slug'])) {
                return route('dynamic.slug', ['slug' => $product['slug']]);
            }
            return route('product.show', ['id' => $product['id']]);
        } catch (\Exception $e) {
            return "/product/{$product['id']}";
        }
    }

    /**
     * Получение ответа об ошибке
     */
    private function getErrorResponse(string $message, string $context): array
    {
        if ($context === 'api') {
            return [
                'success' => false,
                'message' => 'Ошибка при выполнении поиска',
                'error' => config('app.debug') ? $message : 'Внутренняя ошибка сервера'
            ];
        }

        return [
            'data' => [],
            'pagination' => [
                'current_page' => 1,
                'per_page' => 20,
                'total' => 0,
                'last_page' => 0,
                'from' => 0,
                'to' => 0
            ],
            'aggregations' => [],
            'searchError' => 'Произошла ошибка при поиске. Попробуйте позже.'
        ];
    }

    /**
     * Очистка кэша поиска
     */
    public function clearCache(?string $query = null): void
    {
        $this->productSearch->clearSearchCache($query);
        $this->categorySearch->clearCache($query);
    }

    /**
     * Получение статистики кэша
     */
    public function getCacheStats(): array
    {
        return [
            'products' => $this->productSearch->getCacheStats(),
            'categories' => $this->categorySearch->getCacheStats()
        ];
    }
}