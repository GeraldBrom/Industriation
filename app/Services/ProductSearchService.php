<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\Product;
use App\Models\ProductImage;

class ProductSearchService
{
    private ElasticsearchService $elasticsearch;
    private string $indexName;

    // Приоритеты полей согласно требованиям: id -> sku -> name -> description
    private const FIELD_BOOSTS = [
        'sku' => 50.0,
        'sku.keyword' => 60.0,
        'sku.autocomplete' => 40.0,
        'name' => 20.0,
        'name.keyword' => 25.0,
        'name.autocomplete' => 15.0,
        'description' => 5.0,
        'manufacturer' => 10.0,
        'categories.name' => 8.0,
        'attributes.value' => 3.0,
    ];

    public function __construct(ElasticsearchService $elasticsearch)
    {
        $this->elasticsearch = $elasticsearch;
        $this->indexName = $this->elasticsearch->getIndexName('products');
    }

    /**
     * Основной метод поиска товаров с оптимизацией и кэшированием
     */
    public function search(
        string $query,
        array $filters = [],
        array $sort = [],
        int $page = 1,
        int $perPage = 20,
        bool $includeInactive = false
    ): array {
        // Если кэш включен, используем оптимизированный поиск
        if (config('search.cache.enabled', true)) {
            return $this->optimizedSearchWithCache($query, $filters, $sort, $page, $perPage, $includeInactive);
        }

        // Иначе используем простой поиск без кэша
        return $this->simpleSearch($query, $filters, $sort, $page, $perPage, $includeInactive);
    }

    /**
     * Простой поиск без кэша (как в оригинале)
     */
    private function simpleSearch(
        string $query,
        array $filters,
        array $sort,
        int $page,
        int $perPage,
        bool $includeInactive
    ): array {
        $searchQuery = $this->buildSearchQuery($query, $filters, $sort, $page, $perPage, $includeInactive);

        $response = $this->elasticsearch->search($this->indexName, $searchQuery);

        return $this->formatSearchResponse($response, $page, $perPage);
    }

    /**
     * Оптимизированный поиск с кэшированием
     */
    private function optimizedSearchWithCache(
        string $query,
        array $filters,
        array $sort,
        int $page,
        int $perPage,
        bool $includeInactive
    ): array {
        // Создаем уникальный ключ для кэша на основе параметров поиска
        $cacheKey = $this->generateSearchCacheKey($query, $filters, $sort, $includeInactive);

        // Ключ для кэша всех результатов поиска
        $searchResultsCacheKey = "{$cacheKey}_full_results";

        // Время жизни кэша - 15 минут для результатов поиска
        $searchCacheTTL = config('search.cache.search_results_ttl', 900);

        // Время жизни кэша страниц - 5 минут
        $pageCacheTTL = config('search.cache.page_cache_ttl', 300);

        // Получаем полные результаты из кэша или выполняем поиск
        $fullResults = Cache::remember($searchResultsCacheKey, $searchCacheTTL, function () use ($query, $filters, $sort, $includeInactive) {
            Log::info('Выполняем новый поиск в ES', [
                'query' => $query,
                'filters' => $filters
            ]);

            return $this->performElasticsearchSearch($query, $filters, $sort, $includeInactive);
        });

        if (empty($fullResults['hits']) || ($fullResults['total'] ?? 0) === 0) {
            return $this->emptySearchResult($page, $perPage);
        }

        // Получаем данные для конкретной страницы
        $pageResults = $this->paginateResults($fullResults, $page, $perPage);

        // Кэшируем обогащенные данные страницы
        $pageCacheKey = "{$cacheKey}_page_{$page}_per_{$perPage}";

        return Cache::remember($pageCacheKey, $pageCacheTTL, function () use ($pageResults, $query) {
            return $this->enrichPageResults($pageResults, $query);
        });
    }

    /**
     * Выполняем поиск в Elasticsearch с оптимизированным запросом
     */
    private function performElasticsearchSearch(
        string $query,
        array $filters,
        array $sort,
        bool $includeInactive
    ): array {
        $searchQuery = $this->buildOptimizedSearchQuery($query, $filters, $sort, $includeInactive);

        // Добавляем размер результатов
        if (!empty($query)) {
            $searchQuery['size'] = 1000; // Максимум результатов за раз
        } else {
            $searchQuery['size'] = 500; // Для catalog без поиска меньше
        }

        // Выполняем обычный поиск (без scroll сначала)
        $response = $this->elasticsearch->search($this->indexName, $searchQuery);

        $allHits = $response['hits']['hits'] ?? [];
        $total = $response['hits']['total']['value'] ?? 0;

        // Если результатов больше чем получено, используем scroll API
        if ($total > count($allHits) && $total > 1000) {
            // Повторяем запрос со scroll
            $searchQuery['scroll'] = '5m';
            $scrollResponse = $this->elasticsearch->search($this->indexName, $searchQuery);

            if (!empty($scrollResponse['_scroll_id'])) {
                $allHits = $this->scrollAllResults($scrollResponse['_scroll_id'], $scrollResponse['hits']['hits'] ?? []);
            }
        }

        return [
            'hits' => $allHits,
            'total' => $total,
            'aggregations' => $response['aggregations'] ?? []
        ];
    }

    /**
     * Получаем все результаты через scroll API
     */
    private function scrollAllResults(string $scrollId, array $initialHits): array
    {
        $allHits = $initialHits;
        $maxIterations = 10; // Защита от бесконечного цикла
        $iterations = 0;

        try {
            while ($iterations < $maxIterations) {
                $response = $this->elasticsearch->getClient()->scroll([
                    'scroll_id' => $scrollId,
                    'scroll' => '5m'
                ]);

                $responseArray = $response->asArray();
                $hits = $responseArray['hits']['hits'] ?? [];

                if (empty($hits)) {
                    break;
                }

                $allHits = array_merge($allHits, $hits);
                $scrollId = $responseArray['_scroll_id'];
                $iterations++;
            }

            // Очищаем scroll context
            $this->elasticsearch->getClient()->clearScroll([
                'scroll_id' => $scrollId
            ]);

        } catch (\Exception $e) {
            Log::warning('Ошибка при получении scroll результатов', [
                'error' => $e->getMessage(),
                'scroll_id' => $scrollId
            ]);
        }

        return $allHits;
    }

    /**
     * Построить оптимизированный поисковый запрос
     */
    private function buildOptimizedSearchQuery(
        string $query,
        array $filters,
        array $sort,
        bool $includeInactive
    ): array {
        // Используем существующую логику из ProductSearchService, но с оптимизациями
        $searchQuery = [
            'query' => [
                'bool' => [
                    'must' => [],
                    'filter' => []
                ]
            ],
            '_source' => [
                'includes' => [
                    'id', 'sku', 'name', 'price', 'manufacturer',
                    'categories', 'quantity', 'is_active', 'is_featured',
                    'sales_count', 'views_count', 'created_at', 'updated_at'
                ]
            ],
            'track_total_hits' => true
        ];

        // Основной поисковый запрос с теми же приоритетами
        if (!empty($query)) {
            // Точные совпадения с высоким приоритетом
            $searchQuery['query']['bool']['should'] = [
                ['term' => ['id' => ['value' => is_numeric($query) ? (int)$query : 0, 'boost' => 100.0]]],
                ['term' => ['sku.keyword' => ['value' => $query, 'boost' => 200.0]]],
                ['term' => ['name.keyword' => ['value' => $query, 'boost' => 50.0]]],
                ['match_phrase' => ['name' => ['query' => $query, 'boost' => 120.0]]],
                ['match_phrase_prefix' => ['name' => ['query' => $query, 'boost' => 70.0]]],
                ['match_phrase_prefix' => ['sku' => ['query' => $query, 'boost' => 30.0]]],
                ['match' => ['name' => ['query' => $query, 'boost' => 100.0, 'operator' => 'and']]],
                ['multi_match' => [
                    'query' => $query,
                    'type' => 'best_fields',
                    'fields' => [
                        'sku^25', 'name^10', 'manufacturer^5', 'categories.name^4', 'description^2.5', 'attributes.value^1.5'
                    ],
                    'fuzziness' => 'AUTO',
                    'operator' => 'or',
                    'minimum_should_match' => '50%'
                ]]
            ];
            $searchQuery['query']['bool']['minimum_should_match'] = 1;
        } else {
            $searchQuery['query']['bool']['must'][] = ['match_all' => new \stdClass()];
        }

        // Фильтры
        if (!$includeInactive) {
            $searchQuery['query']['bool']['filter'][] = ['term' => ['is_active' => true]];
        }

        $this->applyOptimizedFilters($searchQuery, $filters);
        $this->applyOptimizedSorting($searchQuery, $sort, !empty($query));

        return $searchQuery;
    }

    /**
     * Применить оптимизированные фильтры
     */
    private function applyOptimizedFilters(array &$searchQuery, array $filters): void
    {
        foreach ($filters as $field => $value) {
            switch ($field) {
                case 'price_from':
                    $searchQuery['query']['bool']['filter'][] = [
                        'range' => ['price' => ['gte' => (float)$value]]
                    ];
                    break;
                case 'price_to':
                    $searchQuery['query']['bool']['filter'][] = [
                        'range' => ['price' => ['lte' => (float)$value]]
                    ];
                    break;
                case 'manufacturer':
                    $searchQuery['query']['bool']['filter'][] = is_array($value)
                        ? ['terms' => ['manufacturer.keyword' => $value]]
                        : ['term' => ['manufacturer.keyword' => $value]];
                    break;
                case 'category':
                    $searchQuery['query']['bool']['filter'][] = [
                        'nested' => [
                            'path' => 'categories',
                            'query' => ['term' => ['categories.id' => (int)$value]]
                        ]
                    ];
                    break;
                case 'categories':
                    if (is_array($value)) {
                        $searchQuery['query']['bool']['filter'][] = [
                            'nested' => [
                                'path' => 'categories',
                                'query' => ['terms' => ['categories.id' => array_map('intval', $value)]]
                            ]
                        ];
                    }
                    break;
                case 'in_stock':
                    if ($value) {
                        $searchQuery['query']['bool']['filter'][] = [
                            'range' => ['quantity' => ['gt' => 0]]
                        ];
                    }
                    break;
                case 'is_featured':
                    $searchQuery['query']['bool']['filter'][] = [
                        'term' => ['is_featured' => (bool)$value]
                    ];
                    break;
            }
        }
    }

    /**
     * Применить оптимизированную сортировку
     */
    private function applyOptimizedSorting(array &$searchQuery, array $sort, bool $hasQuery): void
    {
        if (empty($sort)) {
            $searchQuery['sort'] = $hasQuery
                ? [
                    '_score' => ['order' => 'desc'],
                    'sales_count' => ['order' => 'desc'],
                    'views_count' => ['order' => 'desc'],
                    'id' => ['order' => 'desc']
                ]
                : [
                    'is_featured' => ['order' => 'desc'],
                    'sales_count' => ['order' => 'desc'],
                    'views_count' => ['order' => 'desc'],
                    'id' => ['order' => 'desc']
                ];
            return;
        }

        $sortFields = [];
        foreach ($sort as $field => $direction) {
            $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

            switch ($field) {
                case 'price':
                case 'quantity':
                case 'views_count':
                case 'sales_count':
                case 'created_at':
                    $sortFields[$field] = ['order' => $direction];
                    break;
                case 'name':
                    $sortFields['name.keyword'] = ['order' => $direction];
                    break;
                case 'manufacturer':
                    $sortFields['manufacturer.keyword'] = ['order' => $direction];
                    break;
                case 'relevance':
                    if ($hasQuery) {
                        $sortFields['_score'] = ['order' => $direction];
                    }
                    break;
            }
        }

        if (!empty($sortFields)) {
            $searchQuery['sort'] = $sortFields;
        }
    }

    /**
     * Разбивка результатов на страницы
     */
    private function paginateResults(array $fullResults, int $page, int $perPage): array
    {
        $hits = $fullResults['hits'] ?? [];
        $total = $fullResults['total'] ?? 0;

        $offset = ($page - 1) * $perPage;
        $pageHits = array_slice($hits, $offset, $perPage);

        return [
            'hits' => $pageHits,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'aggregations' => $fullResults['aggregations'] ?? []
        ];
    }

    /**
     * Обогащение результатов страницы дополнительными данными
     */
    private function enrichPageResults(array $pageResults, string $query): array
    {
        $hits = $pageResults['hits'] ?? [];

        if (empty($hits)) {
            return $this->formatEmptyResponse($pageResults, $query);
        }

        // Извлекаем ID товаров для пакетного запроса к БД
        $productIds = array_map(fn($hit) => $hit['_source']['id'], $hits);

        // Получаем изображения одним запросом
        $productImagesData = $this->getProductImages($productIds);

        // Обогащаем данные поиска
        $enrichedProducts = [];
        foreach ($hits as $hit) {
            $product = $hit['_source'];
            $product['_score'] = $hit['_score'] ?? null;

            // Добавляем изображения если есть
            if (isset($productImagesData[$product['id']])) {
                $product['product_images'] = $productImagesData[$product['id']]['images'];
                $product['main_image'] = $productImagesData[$product['id']]['main_image'];
            } else {
                $product['product_images'] = [];
                $product['main_image'] = null;
            }

            $enrichedProducts[] = $product;
        }

        return [
            'data' => $enrichedProducts,
            'pagination' => [
                'current_page' => $pageResults['page'],
                'per_page' => $pageResults['per_page'],
                'total' => $pageResults['total'],
                'last_page' => ceil($pageResults['total'] / $pageResults['per_page']),
                'from' => (($pageResults['page'] - 1) * $pageResults['per_page']) + 1,
                'to' => min($pageResults['page'] * $pageResults['per_page'], $pageResults['total'])
            ],
            'aggregations' => $pageResults['aggregations'] ?? [],
            'query' => $query
        ];
    }

    /**
     * Получение изображений товаров одним запросом
     */
    private function getProductImages(array $productIds): array
    {
        if (empty($productIds)) {
            return [];
        }

        // Кэшируем изображения на 30 минут
        $imagesCacheKey = 'product_images_' . md5(implode(',', $productIds));

        return Cache::remember($imagesCacheKey, 1800, function () use ($productIds) {
            $products = Product::whereIn('id', $productIds)
                ->select(['id', 'main_image'])
                ->get()
                ->keyBy('id');

            // Получаем изображения отдельным запросом, чтобы обойти конфликт с accessor
            $productImageModels = ProductImage::whereIn('product_id', $productIds)
                ->orderBy('sort_order')
                ->get()
                ->groupBy('product_id');

            $result = [];
            foreach ($products as $id => $product) {
                $imageModels = $productImageModels->get($id, collect());
                $result[$id] = [
                    'main_image' => $product->main_image,
                    'images' => $imageModels->take(1)->map(function($imageModel) {
                        return ['url' => $imageModel->image];
                    })->toArray()
                ];
            }

            return $result;
        });
    }

    /**
     * Генерация ключа кэша для поиска
     */
    private function generateSearchCacheKey(string $query, array $filters, array $sort, bool $includeInactive): string
    {
        $params = [
            'query' => $query,
            'filters' => $filters,
            'sort' => $sort,
            'include_inactive' => $includeInactive
        ];

        return 'search_' . md5(json_encode($params));
    }

    /**
     * Пустой результат поиска
     */
    private function emptySearchResult(int $page, int $perPage): array
    {
        return [
            'data' => [],
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => 0,
                'last_page' => 0,
                'from' => 0,
                'to' => 0
            ],
            'aggregations' => []
        ];
    }

    /**
     * Форматирование пустого ответа
     */
    private function formatEmptyResponse(array $pageResults, string $query): array
    {
        return [
            'data' => [],
            'pagination' => [
                'current_page' => $pageResults['page'] ?? 1,
                'per_page' => $pageResults['per_page'] ?? 20,
                'total' => 0,
                'last_page' => 0,
                'from' => 0,
                'to' => 0
            ],
            'aggregations' => $pageResults['aggregations'] ?? [],
            'query' => $query
        ];
    }

    /**
     * Очистка кэша поиска
     */
    public function clearSearchCache(?string $query = null): void
    {
        if ($query) {
            // Очищаем кэш для конкретного запроса
            $pattern = 'search_*' . md5($query) . '*';
        } else {
            // Очищаем весь кэш поиска
            $pattern = 'search_*';
        }

        // Очистка по паттерну (зависит от драйвера кэша)
        try {
            Cache::flush();
            Log::info('Кэш поиска очищен', ['pattern' => $pattern]);
        } catch (\Exception $e) {
            Log::error('Ошибка очистки кэша поиска: ' . $e->getMessage());
        }
    }

    /**
     * Статистика кэша
     */
    public function getCacheStats(): array
    {
        // Возвращаем статистику использования кэша
        return [
            'cache_driver' => config('cache.default'),
            'search_cache_ttl' => 900,
            'page_cache_ttl' => 300,
            'images_cache_ttl' => 1800
        ];
    }

    /**
     * Быстрый поиск по точному совпадению SKU
     */
    public function searchBySku(string $sku): ?array
    {
        $query = [
            'query' => [
                'bool' => [
                    'must' => [
                        [
                            'term' => [
                                'sku.keyword' => $sku
                            ]
                        ]
                    ],
                    'filter' => [
                        [
                            'term' => [
                                'is_active' => true
                            ]
                        ]
                    ]
                ]
            ],
            'size' => 1
        ];

        $response = $this->elasticsearch->search($this->indexName, $query);

        if (empty($response['hits']['hits'])) {
            return null;
        }

        return $response['hits']['hits'][0]['_source'];
    }

    /**
     * Автодополнение для поиска
     */
    public function autocomplete(string $query, int $limit = 10): array
    {
        // Комбинированный запрос для получения подсказок разных типов
        $searchQuery = [
            'query' => [
                'bool' => [
                    'should' => [
                        // Подсказки по товарам
                        [
                            'bool' => [
                                'should' => [
                                    [
                                        'match_phrase_prefix' => [
                                            'name' => [
                                                'query' => $query,
                                                'boost' => 3.0
                                            ]
                                        ]
                                    ],
                                    [
                                        'match_phrase_prefix' => [
                                            'sku' => [
                                                'query' => $query,
                                                'boost' => 4.0
                                            ]
                                        ]
                                    ],
                                    [
                                        'match_phrase_prefix' => [
                                            'manufacturer' => [
                                                'query' => $query,
                                                'boost' => 2.0
                                            ]
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ],
                    'filter' => [
                        [
                            'term' => [
                                'is_active' => true
                            ]
                        ]
                    ]
                ]
            ],
            '_source' => ['id', 'sku', 'name', 'price', 'manufacturer', 'categories'],
            'size' => $limit * 2, // Берем больше для фильтрации
            'sort' => [
                '_score' => ['order' => 'desc'],
                'sales_count' => ['order' => 'desc']
            ]
        ];

        $response = $this->elasticsearch->search($this->indexName, $searchQuery);

        $suggestions = [];
        $addedTexts = []; // Для предотвращения дубликатов

        if (isset($response['hits']['hits'])) {
            foreach ($response['hits']['hits'] as $hit) {
                $source = $hit['_source'];

                // Добавляем предложение по названию товара
                if (!empty($source['name']) && !in_array(strtolower($source['name']), $addedTexts)) {
                    $suggestions[] = [
                        'text' => $source['name'],
                        'type' => 'product',
                        'sku' => $source['sku'] ?? null,
                        'price' => $source['price'] ?? null,
                        'url' => $this->generateProductUrl($source),
                        'count' => null
                    ];
                    $addedTexts[] = strtolower($source['name']);
                }

                // Добавляем предложение по SKU (если отличается от названия)
                if (!empty($source['sku']) && !in_array(strtolower($source['sku']), $addedTexts)) {
                    $suggestions[] = [
                        'text' => $source['sku'],
                        'type' => 'product',
                        'sku' => $source['sku'],
                        'price' => $source['price'] ?? null,
                        'url' => $this->generateProductUrl($source),
                        'count' => null
                    ];
                    $addedTexts[] = strtolower($source['sku']);
                }

                // Добавляем предложение по производителю
                if (!empty($source['manufacturer']) && !in_array(strtolower($source['manufacturer']), $addedTexts)) {
                    $suggestions[] = [
                        'text' => $source['manufacturer'],
                        'type' => 'brand',
                        'sku' => null,
                        'price' => null,
                        'url' => $this->generateBrandUrl($source['manufacturer']),
                        'count' => $this->countProductsByManufacturer($source['manufacturer'])
                    ];
                    $addedTexts[] = strtolower($source['manufacturer']);
                }

                if (count($suggestions) >= $limit) {
                    break;
                }
            }
        }

        // Добавляем подсказки по категориям если места еще достаточно
        if (count($suggestions) < $limit) {
            $categorySuggestions = $this->getCategorySuggestions($query, $limit - count($suggestions));
            $suggestions = array_merge($suggestions, $categorySuggestions);
        }

        return array_slice($suggestions, 0, $limit);
    }

    /**
     * Поиск похожих товаров
     */
    public function findSimilar(int $productId, int $limit = 5): array
    {
        // Сначала получаем товар для анализа
        $productQuery = [
            'query' => [
                'term' => [
                    'id' => $productId
                ]
            ],
            'size' => 1
        ];

        $productResponse = $this->elasticsearch->search($this->indexName, $productQuery);

        if (empty($productResponse['hits']['hits'])) {
            return [];
        }

        $product = $productResponse['hits']['hits'][0]['_source'];

        // Строим запрос для поиска похожих товаров
        $similarQuery = [
            'query' => [
                'bool' => [
                    'should' => [],
                    'must_not' => [
                        [
                            'term' => [
                                'id' => $productId
                            ]
                        ]
                    ],
                    'filter' => [
                        [
                            'term' => [
                                'is_active' => true
                            ]
                        ]
                    ]
                ]
            ],
            'size' => $limit
        ];

        // Добавляем условия для поиска похожих товаров
        if (!empty($product['manufacturer'])) {
            $similarQuery['query']['bool']['should'][] = [
                'match' => [
                    'manufacturer' => [
                        'query' => $product['manufacturer'],
                        'boost' => 3.0
                    ]
                ]
            ];
        }

        if (!empty($product['categories'])) {
            foreach ($product['categories'] as $category) {
                $similarQuery['query']['bool']['should'][] = [
                    'nested' => [
                        'path' => 'categories',
                        'query' => [
                            'term' => [
                                'categories.id' => $category['id']
                            ]
                        ],
                        'boost' => 2.0
                    ]
                ];
            }
        }

        if (!empty($product['name'])) {
            $similarQuery['query']['bool']['should'][] = [
                'match' => [
                    'name' => [
                        'query' => $product['name'],
                        'boost' => 1.5
                    ]
                ]
            ];
        }

        $response = $this->elasticsearch->search($this->indexName, $similarQuery);

        return $this->formatProducts($response['hits']['hits'] ?? []);
    }

    /**
     * Получить агрегации для фильтров
     */
    public function getAggregations(string $query = '', array $filters = []): array
    {
        $searchQuery = [
            'query' => [
                'bool' => [
                    'must' => [],
                    'filter' => [
                        [
                            'term' => [
                                'is_active' => true
                            ]
                        ]
                    ]
                ]
            ],
            'size' => 0,
            'aggs' => [
                'manufacturers' => [
                    'terms' => [
                        'field' => 'manufacturer.keyword',
                        'size' => 50
                    ]
                ],
                'categories' => [
                    'nested' => [
                        'path' => 'categories'
                    ],
                    'aggs' => [
                        'category_names' => [
                            'terms' => [
                                'field' => 'categories.name.keyword',
                                'size' => 50
                            ]
                        ]
                    ]
                ],
                'price_stats' => [
                    'stats' => [
                        'field' => 'price'
                    ]
                ],
                'price_ranges' => [
                    'range' => [
                        'field' => 'price',
                        'ranges' => [
                            ['to' => 1000],
                            ['from' => 1000, 'to' => 5000],
                            ['from' => 5000, 'to' => 10000],
                            ['from' => 10000, 'to' => 50000],
                            ['from' => 50000]
                        ]
                    ]
                ]
            ]
        ];

        if (!empty($query)) {
            $searchQuery['query']['bool']['must'][] = [
                'multi_match' => [
                    'query' => $query,
                    'fields' => array_keys(self::FIELD_BOOSTS)
                ]
            ];
        } else {
            $searchQuery['query']['bool']['must'][] = [
                'match_all' => new \stdClass()
            ];
        }

        $this->applyOptimizedFilters($searchQuery, $filters);

        $response = $this->elasticsearch->search($this->indexName, $searchQuery);

        return $response['aggregations'] ?? [];
    }

    /**
     * Форматировать товары из результатов поиска
     */
    private function formatProducts(array $hits): array
    {
        return array_map(function ($hit) {
            $product = $hit['_source'];
            $product['_score'] = $hit['_score'] ?? null;
            return $product;
        }, $hits);
    }

    /**
     * Генерировать URL для товара
     */
    private function generateProductUrl(array $source): ?string
    {
        if (empty($source['id'])) {
            return null;
        }

        // Предполагаем, что есть роут для товара по ID
        try {
            return route('product.show', ['id' => $source['id']]);
        } catch (\Exception $e) {
            return "/product/{$source['id']}";
        }
    }

    /**
     * Генерировать URL для бренда
     */
    private function generateBrandUrl(string $manufacturer): string
    {
        return "/search?manufacturer=" . urlencode($manufacturer);
    }

    /**
     * Генерировать URL для категории
     */
    private function generateCategoryUrl(string $categoryName): string
    {
        return "/search?category=" . urlencode($categoryName);
    }

    /**
     * Подсчитать количество товаров по производителю
     */
    private function countProductsByManufacturer(string $manufacturer): int
    {
        $countQuery = [
            'query' => [
                'bool' => [
                    'must' => [
                        [
                            'term' => [
                                'manufacturer.keyword' => $manufacturer
                            ]
                        ]
                    ],
                    'filter' => [
                        [
                            'term' => [
                                'is_active' => true
                            ]
                        ]
                    ]
                ]
            ],
            'size' => 0,
            'track_total_hits' => true
        ];

        $response = $this->elasticsearch->search($this->indexName, $countQuery);
        return $response['hits']['total']['value'] ?? 0;
    }

    /**
     * Получить подсказки по категориям
     */
    private function getCategorySuggestions(string $query, int $limit): array
    {
        $categoryQuery = [
            'query' => [
                'bool' => [
                    'should' => [
                        [
                            'nested' => [
                                'path' => 'categories',
                                'query' => [
                                    'match_phrase_prefix' => [
                                        'categories.name' => [
                                            'query' => $query,
                                            'boost' => 2.0
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ],
                    'filter' => [
                        [
                            'term' => [
                                'is_active' => true
                            ]
                        ]
                    ]
                ]
            ],
            'aggs' => [
                'categories' => [
                    'nested' => [
                        'path' => 'categories'
                    ],
                    'aggs' => [
                        'filtered_categories' => [
                            'filter' => [
                                'match_phrase_prefix' => [
                                    'categories.name' => $query
                                ]
                            ],
                            'aggs' => [
                                'category_names' => [
                                    'terms' => [
                                        'field' => 'categories.name.keyword',
                                        'size' => $limit
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            'size' => 0
        ];

        $response = $this->elasticsearch->search($this->indexName, $categoryQuery);

        $suggestions = [];
        if (isset($response['aggregations']['categories']['filtered_categories']['category_names']['buckets'])) {
            foreach ($response['aggregations']['categories']['filtered_categories']['category_names']['buckets'] as $bucket) {
                $suggestions[] = [
                    'text' => $bucket['key'],
                    'type' => 'category',
                    'sku' => null,
                    'price' => null,
                    'url' => $this->generateCategoryUrl($bucket['key']),
                    'count' => $bucket['doc_count']
                ];
            }
        }

        return $suggestions;
    }

    /**
     * Построить поисковый запрос (из старой версии сервиса)
     */
    private function buildSearchQuery(
        string $query,
        array $filters,
        array $sort,
        int $page,
        int $perPage,
        bool $includeInactive
    ): array {
        $searchQuery = [
            'query' => [
                'bool' => [
                    'must' => [],
                    'filter' => []
                ]
            ],
            'sort' => [],
            'from' => ($page - 1) * $perPage,
            'size' => $perPage,
            'track_total_hits' => true
        ];

        // Основной поисковый запрос
        if (!empty($query)) {
            // Проверяем, является ли запрос числом (возможно ID товара)
            if (is_numeric($query)) {
                $searchQuery['query']['bool']['should'][] = [
                    'term' => [
                        'id' => [
                            'value' => (int)$query,
                            'boost' => 100.0
                        ]
                    ]
                ];
            }

            // Перемещаем multi_match в should с меньшим приоритетом
            $searchQuery['query']['bool']['should'][] = [
                'multi_match' => [
                    'query' => $query,
                    'type' => 'best_fields',
                    'fields' => array_map(
                        fn($field, $boost) => "{$field}^{$boost}",
                        array_keys(self::FIELD_BOOSTS),
                        array_map(fn($boost) => $boost * 0.5, self::FIELD_BOOSTS) // Снижаем приоритет
                    ),
                    'fuzziness' => 'AUTO',
                    'operator' => 'or',
                    'minimum_should_match' => '50%'
                ]
            ];

            // Добавляем дополнительные запросы для точного совпадения с высоким приоритетом
            if (!isset($searchQuery['query']['bool']['should'])) {
                $searchQuery['query']['bool']['should'] = [];
            }

            $searchQuery['query']['bool']['should'] = array_merge(
                $searchQuery['query']['bool']['should'],
                [
                    [
                        'term' => [
                            'sku.keyword' => [
                                'value' => $query,
                                'boost' => 200.0  // Увеличиваем приоритет точного совпадения SKU
                            ]
                        ]
                    ],
                    [
                        'term' => [
                            'name.keyword' => [
                                'value' => $query,
                                'boost' => 50.0
                            ]
                        ]
                    ],
                    [
                        'match_phrase_prefix' => [
                            'sku' => [
                                'query' => $query,
                                'boost' => 30.0
                            ]
                        ]
                    ],
                    [
                        'match_phrase_prefix' => [
                            'name' => [
                                'query' => $query,
                                'boost' => 70.0  // Увеличиваем приоритет для префиксов названия
                            ]
                        ]
                    ],
                    // Дополнительный приоритет для слов в начале названия
                    [
                        'match' => [
                            'name' => [
                                'query' => $query,
                                'boost' => 100.0,  // Высокий приоритет для начала названия
                                'operator' => 'and'
                            ]
                        ]
                    ],
                    // Поиск точной фразы в начале названия с максимальным приоритетом
                    [
                        'match_phrase' => [
                            'name' => [
                                'query' => $query,
                                'boost' => 120.0  // Максимальный приоритет для точной фразы
                            ]
                        ]
                    ]
                ]
            );

            // Устанавливаем минимальное количество совпадений
            $searchQuery['query']['bool']['minimum_should_match'] = 1;
        } else {
            // Если запрос пустой, показываем все товары
            $searchQuery['query']['bool']['must'][] = [
                'match_all' => new \stdClass()
            ];
        }

        // Фильтр активности товаров
        if (!$includeInactive) {
            $searchQuery['query']['bool']['filter'][] = [
                'term' => [
                    'is_active' => true
                ]
            ];
        }

        // Применяем дополнительные фильтры
        $this->applyFilters($searchQuery, $filters);

        // Применяем сортировку
        $this->applySorting($searchQuery, $sort, !empty($query));

        return $searchQuery;
    }

    /**
     * Применить фильтры к запросу
     */
    private function applyFilters(array &$searchQuery, array $filters): void
    {
        foreach ($filters as $field => $value) {
            switch ($field) {
                case 'price_from':
                    $searchQuery['query']['bool']['filter'][] = [
                        'range' => [
                            'price' => [
                                'gte' => (float)$value
                            ]
                        ]
                    ];
                    break;

                case 'price_to':
                    $searchQuery['query']['bool']['filter'][] = [
                        'range' => [
                            'price' => [
                                'lte' => (float)$value
                            ]
                        ]
                    ];
                    break;

                case 'manufacturer':
                    if (is_array($value)) {
                        $searchQuery['query']['bool']['filter'][] = [
                            'terms' => [
                                'manufacturer.keyword' => $value
                            ]
                        ];
                    } else {
                        $searchQuery['query']['bool']['filter'][] = [
                            'term' => [
                                'manufacturer.keyword' => $value
                            ]
                        ];
                    }
                    break;

                case 'category':
                    $searchQuery['query']['bool']['filter'][] = [
                        'nested' => [
                            'path' => 'categories',
                            'query' => [
                                'term' => [
                                    'categories.id' => (int)$value
                                ]
                            ]
                        ]
                    ];
                    break;

                case 'categories':
                    if (is_array($value)) {
                        $searchQuery['query']['bool']['filter'][] = [
                            'nested' => [
                                'path' => 'categories',
                                'query' => [
                                    'terms' => [
                                        'categories.id' => array_map('intval', $value)
                                    ]
                                ]
                            ]
                        ];
                    }
                    break;

                case 'in_stock':
                    if ($value) {
                        $searchQuery['query']['bool']['filter'][] = [
                            'range' => [
                                'quantity' => [
                                    'gt' => 0
                                ]
                            ]
                        ];
                    }
                    break;

                case 'is_featured':
                    $searchQuery['query']['bool']['filter'][] = [
                        'term' => [
                            'is_featured' => (bool)$value
                        ]
                    ];
                    break;
            }
        }
    }

    /**
     * Применить сортировку к запросу
     */
    private function applySorting(array &$searchQuery, array $sort, bool $hasQuery): void
    {
        if (empty($sort)) {
            if ($hasQuery) {
                // При поиске сортируем по релевантности, затем по популярности
                $searchQuery['sort'] = [
                    '_score' => ['order' => 'desc'],
                    'sales_count' => ['order' => 'desc'],
                    'views_count' => ['order' => 'desc'],
                    'id' => ['order' => 'desc']
                ];
            } else {
                // Без поиска сортируем по популярности
                $searchQuery['sort'] = [
                    'is_featured' => ['order' => 'desc'],
                    'sales_count' => ['order' => 'desc'],
                    'views_count' => ['order' => 'desc'],
                    'id' => ['order' => 'desc']
                ];
            }
            return;
        }

        $sortFields = [];
        foreach ($sort as $field => $direction) {
            $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

            switch ($field) {
                case 'price':
                case 'quantity':
                case 'views_count':
                case 'sales_count':
                case 'created_at':
                    $sortFields[$field] = ['order' => $direction];
                    break;

                case 'name':
                    $sortFields['name.keyword'] = ['order' => $direction];
                    break;

                case 'manufacturer':
                    $sortFields['manufacturer.keyword'] = ['order' => $direction];
                    break;

                case 'relevance':
                    if ($hasQuery) {
                        $sortFields['_score'] = ['order' => $direction];
                    }
                    break;
            }
        }

        if (!empty($sortFields)) {
            $searchQuery['sort'] = $sortFields;
        }
    }

    /**
     * Форматировать ответ поиска
     */
    private function formatSearchResponse(array $response, int $page, int $perPage): array
    {
        $hits = $response['hits'] ?? [];
        $total = $hits['total']['value'] ?? 0;

        return [
            'data' => $this->formatProducts($hits['hits'] ?? []),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => ceil($total / $perPage),
                'from' => ($page - 1) * $perPage + 1,
                'to' => min($page * $perPage, $total)
            ],
            'aggregations' => $response['aggregations'] ?? []
        ];
    }
}