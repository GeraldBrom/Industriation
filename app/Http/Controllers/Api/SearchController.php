<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ProductSearchService;
use App\Models\SearchQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SearchController extends Controller
{
    private ProductSearchService $searchService;

    public function __construct(ProductSearchService $searchService)
    {
        $this->searchService = $searchService;
    }

    /**
     * Поиск товаров
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'q' => 'nullable|string|max:255',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
            'sort' => 'nullable|array',
            'sort.*' => 'in:asc,desc',
            'filters' => 'nullable|array',
            'filters.price_from' => 'nullable|numeric|min:0',
            'filters.price_to' => 'nullable|numeric|min:0',
            'filters.manufacturer' => 'nullable|string|max:255',
            'filters.category' => 'nullable|integer|min:1',
            'filters.categories' => 'nullable|array',
            'filters.categories.*' => 'integer|min:1',
            'filters.in_stock' => 'nullable|boolean',
            'filters.is_featured' => 'nullable|boolean',
            'include_inactive' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка валидации',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $query = $request->input('q', '');
            $page = (int) $request->input('page', 1);
            $perPage = (int) $request->input('per_page', 20);
            $sort = $request->input('sort', []);
            $filters = $request->input('filters', []);
            $includeInactive = (bool) $request->input('include_inactive', false);

            $results = $this->searchService->search(
                $query,
                $filters,
                $sort,
                $page,
                $perPage,
                $includeInactive
            );

            // Записываем статистику поиска
            if (!empty($query)) {
                $totalResults = $results['pagination']['total'] ?? 0;
                SearchQuery::recordQuery(
                    $query,
                    $totalResults,
                    $request->ip(),
                    $request->userAgent()
                );
            }

            return response()->json([
                'success' => true,
                'data' => $results['data'],
                'pagination' => $results['pagination'],
                'aggregations' => $results['aggregations'] ?? null,
                'query' => $query,
                'filters' => $filters,
                'sort' => $sort
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при выполнении поиска',
                'error' => config('app.debug') ? $e->getMessage() : 'Внутренняя ошибка сервера'
            ], 500);
        }
    }

    /**
     * Быстрый поиск по SKU
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function searchBySku(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'sku' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка валидации',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $sku = $request->input('sku');
            $product = $this->searchService->searchBySku($sku);

            if ($product) {
                return response()->json([
                    'success' => true,
                    'data' => $product
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Товар с указанным SKU не найден'
                ], 404);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при поиске товара',
                'error' => config('app.debug') ? $e->getMessage() : 'Внутренняя ошибка сервера'
            ], 500);
        }
    }

    /**
     * Автодополнение для поиска
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function autocomplete(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'q' => 'nullable|string|max:255',
            'limit' => 'nullable|integer|min:1|max:20',
            'include_popular' => 'nullable|in:true,false,1,0',
            'include_categories' => 'nullable|in:true,false,1,0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка валидации',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $query = $request->input('q', '');
            $limit = (int) $request->input('limit', 10);
            $includePopular = in_array($request->input('include_popular', 'true'), ['true', '1', 1, true]);
            $includeCategories = in_array($request->input('include_categories', 'true'), ['true', '1', 1, true]);
            
            $minLength = config('search.autocomplete.min_length', 4);

            // Если запрос пустой, возвращаем популярные запросы и категории
            if (empty($query)) {
                return response()->json([
                    'success' => true,
                    'data' => [],
                    'popular_queries' => $includePopular ? $this->getPopularQueries() : [],
                    'popular_categories' => $includeCategories ? $this->getPopularCategories() : [],
                    'query' => $query
                ]);
            }

            if (strlen($query) < $minLength) {
                return response()->json([
                    'success' => true,
                    'data' => [],
                    'query' => $query,
                    'min_length' => $minLength
                ]);
            }

            $suggestions = $this->searchService->autocomplete($query, $limit);

            return response()->json([
                'success' => true,
                'data' => $suggestions,
                'query' => $query
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при получении автодополнения',
                'error' => config('app.debug') ? $e->getMessage() : 'Внутренняя ошибка сервера'
            ], 500);
        }
    }

    /**
     * Поиск похожих товаров
     * 
     * @param Request $request
     * @param int $productId
     * @return JsonResponse
     */
    public function similar(Request $request, int $productId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'limit' => 'nullable|integer|min:1|max:20'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка валидации',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $limit = (int) $request->input('limit', 5);
            $similarProducts = $this->searchService->findSimilar($productId, $limit);

            return response()->json([
                'success' => true,
                'data' => $similarProducts,
                'product_id' => $productId
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при поиске похожих товаров',
                'error' => config('app.debug') ? $e->getMessage() : 'Внутренняя ошибка сервера'
            ], 500);
        }
    }

    /**
     * Получить агрегации для фильтров
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function aggregations(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'q' => 'nullable|string|max:255',
            'filters' => 'nullable|array',
            'filters.price_from' => 'nullable|numeric|min:0',
            'filters.price_to' => 'nullable|numeric|min:0',
            'filters.manufacturer' => 'nullable|string|max:255',
            'filters.category' => 'nullable|integer|min:1',
            'filters.categories' => 'nullable|array',
            'filters.categories.*' => 'integer|min:1',
            'filters.in_stock' => 'nullable|boolean',
            'filters.is_featured' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка валидации',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $query = $request->input('q', '');
            $filters = $request->input('filters', []);

            $aggregations = $this->searchService->getAggregations($query, $filters);

            return response()->json([
                'success' => true,
                'data' => $aggregations,
                'query' => $query,
                'filters' => $filters
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при получении агрегаций',
                'error' => config('app.debug') ? $e->getMessage() : 'Внутренняя ошибка сервера'
            ], 500);
        }
    }

    /**
     * Получить статистику поиска
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function stats(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'period_days' => 'nullable|integer|min:1|max:365'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка валидации',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $periodDays = (int) $request->input('period_days', 30);

            $stats = SearchQuery::getSearchStats($periodDays);
            $popularQueries = SearchQuery::getPopularQueries(10, $periodDays);
            $queriesWithoutResults = SearchQuery::getQueriesWithoutResults(10);

            return response()->json([
                'success' => true,
                'data' => [
                    'statistics' => $stats,
                    'popular_queries' => $popularQueries,
                    'queries_without_results' => $queriesWithoutResults
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при получении статистики',
                'error' => config('app.debug') ? $e->getMessage() : 'Внутренняя ошибка сервера'
            ], 500);
        }
    }

    /**
     * Получить популярные поисковые запросы
     *
     * @return array
     */
    private function getPopularQueries(): array
    {
        $popularQueries = \App\Models\SearchQuery::getPopularQueries(8, 30);

        // Если нет реальных данных, возвращаем дефолтные
        if (empty($popularQueries)) {
            return [
                'подшипники',
                'уплотнители',
                'ремни',
                'цепи',
                'фильтры',
                'насосы',
                'клапаны',
                'муфты'
            ];
        }

        return $popularQueries;
    }

    /**
     * Получить популярные категории
     *
     * @return array
     */
    private function getPopularCategories(): array
    {
        $popularCategories = \App\Models\Category::withCount('products')
            ->where('is_active', true)
            ->orderByDesc('products_count')
            ->limit(6)
            ->get(['id', 'name', 'slug', 'products_count'])
            ->map(function ($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'url' => route('catalog.category', ['slug' => $category->slug]),
                    'count' => $category->products_count
                ];
            })
            ->toArray();

        // Если нет реальных данных, возвращаем дефолтные
        if (empty($popularCategories)) {
            return [
                [
                    'id' => 1,
                    'name' => 'Подшипники',
                    'url' => '/catalog/bearings',
                    'count' => 1250
                ],
                [
                    'id' => 2,
                    'name' => 'Уплотнители',
                    'url' => '/catalog/seals',
                    'count' => 890
                ],
                [
                    'id' => 3,
                    'name' => 'Ремни и цепи',
                    'url' => '/catalog/belts-chains',
                    'count' => 650
                ],
                [
                    'id' => 4,
                    'name' => 'Фильтры',
                    'url' => '/catalog/filters',
                    'count' => 420
                ],
                [
                    'id' => 5,
                    'name' => 'Насосы',
                    'url' => '/catalog/pumps',
                    'count' => 350
                ],
                [
                    'id' => 6,
                    'name' => 'Клапаны',
                    'url' => '/catalog/valves',
                    'count' => 280
                ]
            ];
        }

        return $popularCategories;
    }
}

