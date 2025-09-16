<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ProductSearchService;
use App\Models\SearchQuery;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class SearchController extends Controller
{
    private ProductSearchService $searchService;

    public function __construct(ProductSearchService $searchService)
    {
        $this->searchService = $searchService;
    }

    /**
     * Отображение страницы поиска
     *
     * @param Request $request
     * @return View
     */
    public function index(Request $request): View
    {
        $query = $request->input('q', '');
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 20);

        $data = [
            'pageTitle' => $query ? "Поиск: {$query}" : 'Поиск по каталогу',
            'pageDescription' => $query ? "Результаты поиска по запросу: {$query}" : 'Поиск товаров в каталоге',
            'query' => $query,
            'breadcrumbs' => [
                ['label' => 'Главная', 'url' => route('home')],
                ['label' => 'Каталог', 'url' => route('catalog.index')],
                ['label' => 'Поиск']
            ],
            'products' => null,
            'categories' => null,
            'pagination' => null,
            'aggregations' => null,
            'totalCount' => 0
        ];

        // Если есть поисковый запрос, выполняем поиск
        if ($query && strlen($query) >= 2) {
            try {
                $filters = $this->extractFiltersFromRequest($request);
                $sort = $this->extractSortFromRequest($request);

                $results = $this->searchService->search(
                    $query,
                    $filters,
                    $sort,
                    $page,
                    $perPage,
                    false
                );

                if (isset($results['data'])) {
                    $products = $results['data'] ?? [];
                    $data['aggregations'] = $results['aggregations'] ?? null;
                    $data['totalCount'] = $results['pagination']['total'] ?? 0;

                    // Дозагружаем изображения для товаров из базы данных
                    if (!empty($products)) {
                        $productIds = array_column($products, 'id');
                        $productImages = \App\Models\Product::whereIn('id', $productIds)
                            ->with(['images' => function($query) {
                                $query->orderBy('sort_order')->limit(5);
                            }])
                            ->get()
                            ->keyBy('id');

                        // Обогащаем данные поиска изображениями из базы
                        foreach ($products as &$product) {
                            if (isset($productImages[$product['id']])) {
                                $dbProduct = $productImages[$product['id']];
                                $images = $dbProduct->images;
                                
                                // Гарантируем работу с коллекцией
                                $product['product_images'] = collect($images)->map(function($image) {
                                    if (is_string($image)) {
                                        // Если изображение - просто строка (URL)
                                        return ['url' => $image];
                                    } elseif (is_array($image)) {
                                        // Если изображение - массив
                                        return ['url' => $image['url'] ?? ''];
                                    } elseif (is_object($image)) {
                                        // Если изображение - объект
                                        return ['url' => $image->url ?? ''];
                                    }
                                    return ['url' => ''];
                                })->toArray();
                            }
                        }
                        unset($product); // Освобождаем ссылку
                    }

                    // Дополнительно ищем категории по запросу
                    $data['categories'] = Category::active()
                        ->where('name', 'like', "%{$query}%")
                        ->ordered()
                        ->limit(10)
                        ->get();

                    // Создаем пагинатор из массива товаров
                    if (!empty($products)) {
                        $currentPage = $results['pagination']['current_page'] ?? 1;
                        $total = $results['pagination']['total'] ?? 0;
                        $perPageValue = $results['pagination']['per_page'] ?? $perPage;

                        $data['products'] = new LengthAwarePaginator(
                            $products,
                            $total,
                            $perPageValue,
                            $currentPage,
                            [
                                'path' => request()->url(),
                                'pageName' => 'page'
                            ]
                        );
                        $data['pagination'] = $data['products'];
                        
                        // Отладочная информация о пагинаторе
                        Log::info('Paginator debug info', [
                            'paginator_count' => $data['products']->count(),
                            'paginator_total' => $data['products']->total(),
                            'paginator_items' => count($data['products']->items()),
                            'current_page' => $currentPage,
                            'per_page' => $perPageValue,
                            'total' => $total
                        ]);
                    } else {
                        $data['products'] = null;
                        $data['pagination'] = null;
                        Log::info('Products are empty, setting null');
                    }
                }

                // Записываем статистику поискового запроса
                SearchQuery::recordQuery(
                    $query,
                    $data['totalCount'],
                    $request->ip(),
                    $request->userAgent()
                );

                // Обновляем заголовок с количеством результатов
                if ($data['totalCount'] > 0) {
                    $data['pageTitle'] = "Поиск: {$query} ({$data['totalCount']} товаров)";
                }

            } catch (\Exception $e) {
                Log::error('Ошибка поиска: ' . $e->getMessage(), [
                    'query' => $query,
                    'page' => $page,
                    'user_agent' => $request->userAgent(),
                    'ip' => $request->ip()
                ]);

                // В случае ошибки показываем пустые результаты
                $data['searchError'] = 'Произошла ошибка при поиске. Попробуйте позже.';
            }
        }

        return view('pages.catalog.search', $data);
    }

    /**
     * Быстрый поиск (редирект)
     *
     * @param Request $request
     * @return RedirectResponse
     */
    public function quickSearch(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'q' => 'required|string|min:1|max:255'
        ]);

        if ($validator->fails()) {
            return redirect()->route('catalog.index')
                ->withErrors($validator)
                ->withInput();
        }

        $query = trim($request->input('q'));

        return redirect()->route('search.index', ['q' => $query]);
    }

    /**
     * Автодополнение для поиска (AJAX)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function autocomplete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'q' => 'nullable|string|max:255',
            'limit' => 'nullable|integer|min:1|max:20',
            'include_popular' => 'nullable|boolean',
            'include_categories' => 'nullable|boolean'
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
            $includePopular = (bool) $request->input('include_popular', true);
            $includeCategories = (bool) $request->input('include_categories', true);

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

            if (strlen($query) < 2) {
                return response()->json([
                    'success' => true,
                    'data' => [],
                    'query' => $query
                ]);
            }

            $suggestions = $this->searchService->autocomplete($query, $limit);

            // Форматируем подсказки для фронтенда
            $formattedSuggestions = collect($suggestions)->map(function ($suggestion) {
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

            return response()->json([
                'success' => true,
                'data' => $formattedSuggestions,
                'query' => $query
            ]);

        } catch (\Exception $e) {
            Log::error('Ошибка автодополнения: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Ошибка при получении подсказок'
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
        $popularQueries = SearchQuery::getPopularQueries(8, 30);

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
        $popularCategories = Category::withCount('products')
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

    /**
     * Преобразовать тип подсказки для фронтенда
     *
     * @param string $type
     * @return string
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
     * Поиск похожих товаров
     *
     * @param Request $request
     * @param int $productId
     * @return View
     */
    public function similar(Request $request, int $productId): View
    {
        try {
            $limit = (int) $request->input('limit', 8);
            $similarProducts = $this->searchService->findSimilar($productId, $limit);

            return view('partials.products.similar-products', [
                'products' => $similarProducts,
                'productId' => $productId
            ]);

        } catch (\Exception $e) {
            Log::error('Ошибка поиска похожих товаров: ' . $e->getMessage(), [
                'product_id' => $productId
            ]);

            return view('partials.products.similar-products', [
                'products' => [],
                'productId' => $productId,
                'error' => 'Не удалось загрузить похожие товары'
            ]);
        }
    }

    /**
     * Поиск по SKU (AJAX)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function searchBySku(Request $request)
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
                    'data' => $product,
                    'redirect_url' => route('dynamic.slug', ['slug' => $product['slug']])
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Товар с указанным SKU не найден'
                ], 404);
            }

        } catch (\Exception $e) {
            Log::error('Ошибка поиска по SKU: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Ошибка при поиске товара'
            ], 500);
        }
    }

    /**
     * Извлечь фильтры из запроса
     *
     * @param Request $request
     * @return array
     */
    private function extractFiltersFromRequest(Request $request): array
    {
        $filters = [];

        // Цена
        if ($request->has('price_from') && $request->input('price_from')) {
            $filters['price_from'] = (float) $request->input('price_from');
        }

        if ($request->has('price_to') && $request->input('price_to')) {
            $filters['price_to'] = (float) $request->input('price_to');
        }

        // Производитель
        if ($request->has('manufacturer') && $request->input('manufacturer')) {
            $filters['manufacturer'] = $request->input('manufacturer');
        }

        // Категория
        if ($request->has('category') && $request->input('category')) {
            $filters['category'] = (int) $request->input('category');
        }

        // Категории (множественный выбор)
        if ($request->has('categories') && is_array($request->input('categories'))) {
            $filters['categories'] = array_map('intval', $request->input('categories'));
        }

        // В наличии
        if ($request->has('in_stock')) {
            $filters['in_stock'] = (bool) $request->input('in_stock');
        }

        // Рекомендуемые
        if ($request->has('is_featured')) {
            $filters['is_featured'] = (bool) $request->input('is_featured');
        }

        return $filters;
    }

    /**
     * Извлечь параметры сортировки из запроса
     *
     * @param Request $request
     * @return array
     */
    private function extractSortFromRequest(Request $request): array
    {
        $sort = [];

        if ($request->has('sort') && is_array($request->input('sort'))) {
            foreach ($request->input('sort') as $field => $direction) {
                if (in_array($direction, ['asc', 'desc'])) {
                    $sort[$field] = $direction;
                }
            }
        }

        // Сортировка по умолчанию
        if (empty($sort)) {
            $sort = ['_score' => 'desc', 'created_at' => 'desc'];
        }

        return $sort;
    }
}