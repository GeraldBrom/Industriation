<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

/**
 * Суперпроизводительный поисковый сервис
 * ЦЕЛЬ: Максимальная скорость поиска и пагинации с агрессивным кэшированием
 */
class ProductSearchService
{
    private ElasticsearchService $elasticsearch;
    private string $indexName;

    // Агрессивные настройки кэша для 430k товаров
    private const FULL_RESULT_CACHE_TTL = 1800;    // 30 минут - полные результаты
    private const PAGE_CACHE_TTL = 3600;           // 1 час - страницы
    private const AGGREGATIONS_CACHE_TTL = 7200;   // 2 часа - агрегации
    private const AUTOCOMPLETE_CACHE_TTL = 900;    // 15 минут - автодополнение

    // Оптимизированные приоритеты полей для большого каталога
    private const FIELD_BOOSTS = [
        'id' => 200.0,                    // Точное совпадение ID
        'sku.keyword' => 150.0,          // Точный SKU
        'sku' => 100.0,                  // Частичный SKU
        'name.keyword' => 80.0,          // Точное название
        'name' => 50.0,                  // Частичное название
        'manufacturer' => 30.0,          // Производитель
        'series.name' => 25.0,           // Серия
        'categories.name' => 20.0,       // Категории
        'search_tags' => 15.0,           // Поисковые теги
        'description' => 10.0,           // Описание
        'attributes.value' => 5.0,       // Атрибуты
    ];

    public function __construct(ElasticsearchService $elasticsearch)
    {
        $this->elasticsearch = $elasticsearch;
        $this->indexName = $this->elasticsearch->getIndexName('products');
    }

    /**
     * Основной поиск с супер-оптимизацией
     */
    public function search(
        string $query,
        array $filters = [],
        array $sort = [],
        int $page = 1,
        int $perPage = 20,
        bool $includeInactive = false
    ): array {

        // Ключ для полного результата поиска
        $fullResultKey = $this->buildFullResultCacheKey($query, $filters, $sort, $includeInactive);

        // Ключ для конкретной страницы
        $pageKey = "search_page:{$fullResultKey}:{$page}:{$perPage}";

        // В тестовом окружении пропускаем Redis кэш
        if (!app()->environment('testing')) {
            try {
                $cachedPage = Redis::get($pageKey);
                if ($cachedPage) {
                    $result = json_decode($cachedPage, true);
                    $result['cached'] = true;
                    $result['cache_source'] = 'page';
                    
                    
                    return $result;
                }

                // Пытаемся получить полный результат из Redis
                $cachedFullResult = Redis::get($fullResultKey);
                if ($cachedFullResult) {
                    $fullResult = json_decode($cachedFullResult, true);

                    // Извлекаем нужную страницу из полного результата
                    $pageResult = $this->extractPageFromFullResult($fullResult, $page, $perPage);

                    // Кэшируем страницу отдельно
                    Redis::setex($pageKey, self::PAGE_CACHE_TTL, json_encode($pageResult));

                    $pageResult['cached'] = true;
                    $pageResult['cache_source'] = 'full_result';
                    
                    
                    return $pageResult;
                }
            } catch (\Exception $e) {
                Log::warning('Redis cache error: ' . $e->getMessage());
            }
        }

        // Если нет кэша - выполняем поиск
        $fullResult = $this->performFullSearch($query, $filters, $sort, $includeInactive);


        // Кэшируем полный результат в Redis (не в тестах)
        if (!app()->environment('testing')) {
            try {
                Redis::setex($fullResultKey, self::FULL_RESULT_CACHE_TTL, json_encode($fullResult));
            } catch (\Exception $e) {
                Log::warning('Redis cache set error: ' . $e->getMessage());
            }
        }

        // Извлекаем нужную страницу
        $pageResult = $this->extractPageFromFullResult($fullResult, $page, $perPage);

        // Кэшируем страницу отдельно (не в тестах)
        if (!app()->environment('testing')) {
            try {
                Redis::setex($pageKey, self::PAGE_CACHE_TTL, json_encode($pageResult));
            } catch (\Exception $e) {
                Log::warning('Redis page cache set error: ' . $e->getMessage());
            }
        }

        $pageResult['cached'] = false;
        $pageResult['cache_source'] = 'fresh';
        
        return $pageResult;
    }

    /**
     * Выполнить полный поиск в ES
     */
    private function performFullSearch(
        string $query,
        array $filters,
        array $sort,
        bool $includeInactive
    ): array {
        $startTime = microtime(true);

        // Ограничиваем выдачу согласно конфигурации
        $maxResults = config('search.results.max_results_limit', 1000);

        $searchParams = [
            'query' => $this->buildOptimizedQuery($query, $filters, $includeInactive),
            'sort' => $this->buildSort($sort),
            'size' => $maxResults,
            '_source' => [
                'id', 'sku', 'name', 'slug', 'price', 'quantity',
                'is_active', 'is_featured', 'manufacturer', 'main_image',
                'categories', 'description', 'in_stock', 'views_count',
                'sales_count', 'popularity_score', 'price_range', 'created_at'
            ]
        ];

        try {
            $response = $this->elasticsearch->search($this->indexName, $searchParams);

            $hits = $response['hits']['hits'] ?? [];
            $total = $response['hits']['total']['value'] ?? 0;

            // Форматируем результаты минимально
            $products = $this->lightweightFormatResults($hits);

            $searchTime = round((microtime(true) - $startTime) * 1000, 2);

            // Определяем, есть ли еще результаты сверх лимита
            $hasMoreResults = $total > $maxResults;
            $displayTotal = $hasMoreResults ? $maxResults : $total;

            return [
                'products' => $products,
                'total' => $displayTotal,
                'actual_total' => $total, // Реальное количество найденных результатов
                'has_more_results' => $hasMoreResults, // Флаг что результатов больше лимита
                'search_limit' => $maxResults, // Лимит поиска
                'search_time' => $searchTime,
                'timestamp' => time(),
            ];

        } catch (\Exception $e) {
            Log::error('Search error: ' . $e->getMessage(), [
                'query' => $query,
                'filters' => $filters
            ]);

            return [
                'products' => [],
                'total' => 0,
                'search_time' => 0,
                'error' => $e->getMessage(),
                'timestamp' => time(),
            ];
        }
    }

    /**
     * Облегченное форматирование результатов
     */
    private function lightweightFormatResults(array $hits): array
    {
        $products = [];

        foreach ($hits as $hit) {
            $source = $hit['_source'] ?? [];

            $product = [
                'id' => $source['id'] ?? 0,
                'sku' => $source['sku'] ?? '',
                'name' => $source['name'] ?? '',
                'slug' => $source['slug'] ?? '',
                'price' => (float)($source['price'] ?? 0),
                'quantity' => (int)($source['quantity'] ?? 0),
                'is_active' => (bool)($source['is_active'] ?? false),
                'is_featured' => (bool)($source['is_featured'] ?? false),
                'manufacturer' => $source['manufacturer'] ?? '',
                'description' => $source['description'] ?? '',
                'in_stock' => (bool)($source['in_stock'] ?? false),
                'views_count' => (int)($source['views_count'] ?? 0),
                'sales_count' => (int)($source['sales_count'] ?? 0),
                'popularity_score' => (float)($source['popularity_score'] ?? 0),
                'price_range' => $source['price_range'] ?? '',
                'created_at' => $source['created_at'] ?? null,
                '_score' => $hit['_score'] ?? 0,
            ];

            // Обрабатываем главное изображение - всегда возвращаем строку или null
            $mainImage = $source['main_image'] ?? null;
            if ($mainImage) {
                if (is_array($mainImage)) {
                    // Если массив - извлекаем путь
                    $product['main_image'] = $mainImage['path'] ?? $mainImage['url'] ?? null;
                } else {
                    // Если строка - используем как есть
                    $product['main_image'] = $mainImage;
                }
            } else {
                $product['main_image'] = null;
            }

            // Обрабатываем категории
            $product['categories'] = array_slice($source['categories'] ?? [], 0, 3);

            $products[] = $product;
        }

        return $products;
    }

    /**
     * Извлечь страницу из полного результата
     */
    private function extractPageFromFullResult(array $fullResult, int $page, int $perPage): array
    {

        $offset = ($page - 1) * $perPage;
        $allProducts = $fullResult['products'] ?? [];
        $total = $fullResult['total'] ?? 0;
        $lastPage = $total > 0 ? (int)ceil($total / $perPage) : 1;
        $from = $total > 0 ? $offset + 1 : 0;
        $to = min($from + count(array_slice($allProducts, $offset, $perPage)) - 1, $total);

        $pageProducts = array_slice($allProducts, $offset, $perPage);

        return [
            'data' => $pageProducts,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
                'from' => $from,
                'to' => $to,
            ],
            'search_time' => $fullResult['search_time'] ?? 0,
            'has_more_results' => $fullResult['has_more_results'] ?? false,
            'actual_total' => $fullResult['actual_total'] ?? $total,
            'search_limit' => $fullResult['search_limit'] ?? config('search.results.max_results_limit', 1000),
        ];
    }


    /**
     * Поиск похожих товаров
     */
    public function findSimilar(int $productId, int $limit = 10): array
    {
        $cacheKey = "similar:{$productId}:{$limit}";

        // В тестовом окружении пропускаем кэш
        if (!app()->environment('testing')) {
            try {
                $cached = Redis::get($cacheKey);
                if ($cached) {
                    return json_decode($cached, true);
                }
            } catch (\Exception $e) {
                Log::warning('Redis similar cache error: ' . $e->getMessage());
            }
        }

        // Сначала получаем исходный товар
        $productQuery = [
            'query' => [
                'term' => ['id' => $productId]
            ],
            'size' => 1,
            '_source' => ['manufacturer', 'categories', 'name', 'series']
        ];

        try {
            $productResponse = $this->elasticsearch->search($this->indexName, $productQuery);
            $productHits = $productResponse['hits']['hits'] ?? [];

            if (empty($productHits)) {
                return [];
            }

            $sourceProduct = $productHits[0]['_source'];

            // Ищем похожие товары
            $similarQuery = [
                'query' => [
                    'bool' => [
                        'should' => [
                            ['match' => ['manufacturer' => ['query' => $sourceProduct['manufacturer'] ?? '', 'boost' => 3]]],
                            ['nested' => [
                                'path' => 'categories',
                                'query' => [
                                    'terms' => [
                                        'categories.id' => array_column($sourceProduct['categories'] ?? [], 'id')
                                    ]
                                ],
                                'boost' => 2
                            ]],
                            ['match' => ['series.name' => ['query' => $sourceProduct['series']['name'] ?? '', 'boost' => 2]]],
                            ['more_like_this' => [
                                'fields' => ['name', 'description'],
                                'like' => [
                                    [
                                        '_index' => $this->indexName,
                                        '_id' => $productId
                                    ]
                                ],
                                'min_term_freq' => 1,
                                'max_query_terms' => 12
                            ]]
                        ],
                        'must_not' => [
                            ['term' => ['id' => $productId]]
                        ],
                        'minimum_should_match' => 1
                    ]
                ],
                'size' => $limit,
                '_source' => ['id', 'name', 'sku', 'price', 'manufacturer', 'main_image']
            ];

            $similarResponse = $this->elasticsearch->search($this->indexName, $similarQuery);
            $similarHits = $similarResponse['hits']['hits'] ?? [];

            $similar = [];
            foreach ($similarHits as $hit) {
                $similar[] = $hit['_source'];
            }

            // Кэшируем результат (не в тестах)
            if (!app()->environment('testing')) {
                Redis::setex($cacheKey, 1800, json_encode($similar)); // Cache for 30 minutes
            }

            return $similar;
        } catch (\Exception $e) {
            Log::error('Similar products error: ' . $e->getMessage(), ['productId' => $productId]);
            return [];
        }
    }

    /**
     * Получение агрегаций для фильтров
     */
    public function getAggregations(string $query = '', array $filters = []): array
    {
        $cacheKey = "aggregations:" . md5($query . serialize($filters));

        // В тестовом окружении пропускаем кэш
        if (!app()->environment('testing')) {
            try {
                $cached = Redis::get($cacheKey);
                if ($cached) {
                    return json_decode($cached, true);
                }
            } catch (\Exception $e) {
                Log::warning('Redis aggregations cache error: ' . $e->getMessage());
            }
        }

        $searchParams = [
            'query' => $this->buildOptimizedQuery($query, $filters, false),
            'size' => 0,
            'aggs' => [
                'manufacturers' => [
                    'terms' => [
                        'field' => 'manufacturer.keyword',
                        'size' => 50
                    ]
                ],
                'price_stats' => [
                    'stats' => [
                        'field' => 'price'
                    ]
                ],
                'categories' => [
                    'nested' => [
                        'path' => 'categories'
                    ],
                    'aggs' => [
                        'category_terms' => [
                            'terms' => [
                                'field' => 'categories.name.keyword',
                                'size' => 20
                            ]
                        ]
                    ]
                ]
            ]
        ];

        try {
            $response = $this->elasticsearch->search($this->indexName, $searchParams);
            $aggregations = $response['aggregations'] ?? [];

            // Кэшируем результат (не в тестах)
            if (!app()->environment('testing')) {
                Redis::setex($cacheKey, self::AGGREGATIONS_CACHE_TTL, json_encode($aggregations));
            }

            return $aggregations;
        } catch (\Exception $e) {
            Log::error('Aggregations error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Построить оптимизированный запрос
     */
    private function buildOptimizedQuery(string $query, array $filters, bool $includeInactive): array
    {
        $boolQuery = ['bool' => ['must' => [], 'filter' => []]];

        // Основной поисковый запрос
        if (!empty(trim($query))) {
            $boolQuery['bool']['must'][] = [
                'function_score' => [
                    'query' => [
                        'dis_max' => [
                            'queries' => [
                                // Точные совпадения (высший приоритет)
                                [
                                    'bool' => [
                                        'should' => [
                                            ['term' => ['id' => ['value' => is_numeric($query) ? (int)$query : 0, 'boost' => self::FIELD_BOOSTS['id']]]],
                                            ['term' => ['sku.keyword' => ['value' => $query, 'boost' => self::FIELD_BOOSTS['sku.keyword']]]],
                                        ]
                                    ]
                                ],
                                // Префиксный поиск
                                [
                                    'multi_match' => [
                                        'query' => $query,
                                        'fields' => [
                                            'sku^100',
                                            'name^50',
                                            'manufacturer^30'
                                        ],
                                        'type' => 'phrase_prefix',
                                    ]
                                ],
                                // Обычный поиск
                                [
                                    'multi_match' => [
                                        'query' => $query,
                                        'fields' => [
                                            'name^20',
                                            'search_tags^15',
                                            'description^10'
                                        ],
                                        'type' => 'best_fields',
                                        'minimum_should_match' => '75%',
                                    ]
                                ],
                            ],
                            'tie_breaker' => 0.3
                        ]
                    ],
                    'functions' => [
                        // Буст по популярности
                        [
                            'field_value_factor' => [
                                'field' => 'popularity_score',
                                'factor' => 0.1,
                                'modifier' => 'log1p',
                                'missing' => 0
                            ]
                        ],
                        // Буст товаров в наличии
                        [
                            'filter' => ['term' => ['in_stock' => true]],
                            'weight' => 1.2
                        ],
                    ],
                    'score_mode' => 'sum',
                    'boost_mode' => 'multiply'
                ]
            ];
        } else {
            // Запрос без поискового терма
            $boolQuery['bool']['must'][] = [
                'function_score' => [
                    'query' => ['match_all' => (object)[]],
                    'functions' => [
                        ['field_value_factor' => ['field' => 'popularity_score', 'factor' => 1.0, 'missing' => 0]],
                        ['filter' => ['term' => ['is_featured' => true]], 'weight' => 2.0],
                    ],
                    'score_mode' => 'sum'
                ]
            ];
        }

        // Фильтры
        if (!$includeInactive) {
            $boolQuery['bool']['filter'][] = ['term' => ['is_active' => true]];
        }

        $this->applyFilters($boolQuery, $filters);

        return $boolQuery;
    }

    /**
     * Применить фильтры
     */
    private function applyFilters(array &$boolQuery, array $filters): void
    {
        foreach ($filters as $key => $value) {
            if ($value === null || $value === '') continue;

            switch ($key) {
                case 'price_from':
                    $boolQuery['bool']['filter'][] = ['range' => ['price' => ['gte' => (float)$value]]];
                    break;
                case 'price_to':
                    $boolQuery['bool']['filter'][] = ['range' => ['price' => ['lte' => (float)$value]]];
                    break;
                case 'manufacturer':
                    $boolQuery['bool']['filter'][] = ['term' => ['manufacturer.keyword' => $value]];
                    break;
                case 'category_id':
                    $boolQuery['bool']['filter'][] = ['nested' => [
                        'path' => 'categories',
                        'query' => ['term' => ['categories.id' => (int)$value]]
                    ]];
                    break;
                case 'in_stock':
                    $boolQuery['bool']['filter'][] = ['term' => ['in_stock' => (bool)$value]];
                    break;
                case 'is_featured':
                    $boolQuery['bool']['filter'][] = ['term' => ['is_featured' => (bool)$value]];
                    break;
            }
        }
    }

    /**
     * Построить сортировку
     */
    private function buildSort(array $sort): array
    {
        if (empty($sort)) {
            return [
                '_score' => ['order' => 'desc'],
                'popularity_score' => ['order' => 'desc'],
                'is_featured' => ['order' => 'desc'],
            ];
        }

        $esSort = [];
        foreach ($sort as $field => $direction) {
            $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

            switch ($field) {
                case 'price':
                    $esSort['price'] = ['order' => $direction];
                    break;
                case 'name':
                    $esSort['name.keyword'] = ['order' => $direction];
                    break;
                case 'popularity':
                    $esSort['popularity_score'] = ['order' => $direction];
                    break;
                default:
                    $esSort['_score'] = ['order' => 'desc'];
                    break;
            }
        }

        return $esSort;
    }

    /**
     * Поиск по SKU с кэшированием
     */
    public function searchBySku(string $sku): ?array
    {
        $cacheKey = "search_sku:" . md5($sku);

        // В тестовом окружении пропускаем кэш
        if (!app()->environment('testing')) {
            try {
                $cached = Redis::get($cacheKey);
                if ($cached) {
                    return json_decode($cached, true);
                }
            } catch (\Exception $e) {
                Log::warning('Redis SKU cache error: ' . $e->getMessage());
            }
        }

        $searchParams = [
            'query' => [
                'bool' => [
                    'must' => [
                        ['term' => ['sku.keyword' => $sku]]
                    ],
                    'filter' => [['term' => ['is_active' => true]]]
                ]
            ],
            'size' => 1
        ];

        try {
            $response = $this->elasticsearch->search($this->indexName, $searchParams);
            $hits = $response['hits']['hits'] ?? [];

            if (empty($hits)) {
                // Кэшируем отсутствие на 5 минут (не в тестах)
                if (!app()->environment('testing')) {
                    Redis::setex($cacheKey, 300, json_encode(null));
                }
                return null;
            }

            $result = $this->lightweightFormatResults($hits)[0] ?? null;

            // Кэшируем результат (не в тестах)
            if (!app()->environment('testing')) {
                Redis::setex($cacheKey, self::PAGE_CACHE_TTL, json_encode($result));
            }

            return $result;
        } catch (\Exception $e) {
            Log::error('SKU search error: ' . $e->getMessage(), ['sku' => $sku]);
            return null;
        }
    }

    /**
     * Автодополнение
     */
    public function autocomplete(string $query, int $limit = 10): array
    {
        if (strlen($query) < 2) {
            return [];
        }

        $cacheKey = "search_autocomplete:" . md5($query . $limit);

        // В тестовом окружении пропускаем кэш
        if (!app()->environment('testing')) {
            try {
                $cached = Redis::get($cacheKey);
                if ($cached) {
                    return json_decode($cached, true);
                }
            } catch (\Exception $e) {
                Log::warning('Redis autocomplete cache error: ' . $e->getMessage());
            }
        }

        $searchParams = [
            'query' => [
                'bool' => [
                    'should' => [
                        // Точное совпадение SKU
                        [
                            'term' => [
                                'sku.keyword' => [
                                    'value' => $query,
                                    'boost' => 10.0
                                ]
                            ]
                        ],
                        // Префикс SKU
                        [
                            'prefix' => [
                                'sku.keyword' => [
                                    'value' => $query,
                                    'boost' => 8.0
                                ]
                            ]
                        ],
                        // Точная фраза в названии
                        [
                            'match_phrase' => [
                                'name' => [
                                    'query' => $query,
                                    'boost' => 5.0
                                ]
                            ]
                        ],
                        // Морфологический поиск в названии
                        [
                            'match' => [
                                'name' => [
                                    'query' => $query,
                                    'fuzziness' => 'AUTO',
                                    'operator' => 'or',
                                    'boost' => 3.0
                                ]
                            ]
                        ],
                        // Поиск по частичному совпадению в названии
                        [
                            'wildcard' => [
                                'name' => [
                                    'value' => "*{$query}*",
                                    'boost' => 2.0
                                ]
                            ]
                        ],
                        // Поиск в SKU с частичным совпадением
                        [
                            'wildcard' => [
                                'sku' => [
                                    'value' => "*{$query}*",
                                    'boost' => 1.5
                                ]
                            ]
                        ]
                    ],
                    'minimum_should_match' => 1
                ]
            ],
            'size' => $limit,
            '_source' => ['id', 'sku', 'name', 'price', 'main_image', 'manufacturer'],
            'sort' => [
                ['_score' => ['order' => 'desc']],
                ['is_featured' => ['order' => 'desc']],
                ['created_at' => ['order' => 'desc']]
            ]
        ];

        try {
            $response = $this->elasticsearch->search($this->indexName, $searchParams);
            $hits = $response['hits']['hits'] ?? [];

            $suggestions = [];
            foreach ($hits as $hit) {
                $source = $hit['_source'];
                $suggestions[] = [
                    'text' => $source['name'] ?? '',
                    'type' => 'product',
                    'id' => $source['id'] ?? 0,
                    'sku' => $source['sku'] ?? '',
                    'manufacturer' => $source['manufacturer'] ?? ''
                ];
            }

            // Кэшируем результат (не в тестах)
            if (!app()->environment('testing')) {
                Redis::setex($cacheKey, self::AUTOCOMPLETE_CACHE_TTL, json_encode($suggestions));
            }

            return $suggestions;
        } catch (\Exception $e) {
            Log::error('Autocomplete error: ' . $e->getMessage(), ['query' => $query]);
            return [];
        }
    }

    /**
     * Ключи кэша
     */
    private function buildFullResultCacheKey(string $query, array $filters, array $sort, bool $includeInactive): string
    {
        $data = [
            'q' => $query,
            'f' => $filters,
            's' => $sort,
            'ia' => $includeInactive
        ];
        return "search_full:" . md5(serialize($data));
    }

    /**
     * Очистка кэша при обновлении товаров
     */
    public function invalidateCache(): int
    {
        $patterns = ['search_*'];
        $deleted = 0;

        try {
            foreach ($patterns as $pattern) {
                $keys = Redis::keys($pattern);
                if (!empty($keys)) {
                    $deleted += Redis::del($keys);
                }
            }
        } catch (\Exception $e) {
            Log::warning('Cache invalidation error: ' . $e->getMessage());
        }

        return $deleted;
    }

    /**
     * Очистка кэша поиска
     */
    public function clearSearchCache(?string $query = null): void
    {
        try {
            if ($query) {
                // Очищаем кэш для конкретного запроса
                $pattern = "search_full:*{$query}*";
                $keys = Redis::keys($pattern);
                if (!empty($keys)) {
                    Redis::del($keys);
                }
            } else {
                // Очищаем весь кэш поиска
                $keys = Redis::keys('search_full:*');
                if (!empty($keys)) {
                    Redis::del($keys);
                }
                $keys = Redis::keys('search_page:*');
                if (!empty($keys)) {
                    Redis::del($keys);
                }
            }
        } catch (\Exception $e) {
            Log::warning('Ошибка очистки кэша поиска: ' . $e->getMessage());
        }
    }

    /**
     * Получение статистики кэша
     */
    public function getCacheStats(): array
    {
        try {
            $fullResultKeys = Redis::keys('search_full:*');
            $pageKeys = Redis::keys('search_page:*');
            
            return [
                'full_results_count' => count($fullResultKeys),
                'page_cache_count' => count($pageKeys),
                'total_keys' => count($fullResultKeys) + count($pageKeys)
            ];
        } catch (\Exception $e) {
            Log::warning('Ошибка получения статистики кэша: ' . $e->getMessage());
            return [
                'full_results_count' => 0,
                'page_cache_count' => 0,
                'total_keys' => 0,
                'error' => $e->getMessage()
            ];
        }
    }
}