<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Сервис поиска, работающий ИСКЛЮЧИТЕЛЬНО с Elasticsearch
 * Никаких обращений к базе данных!
 * Все данные для отображения товаров берутся из индекса ES
 */
class ElasticOnlySearchService
{
    private ElasticsearchService $elasticsearch;
    private string $indexName;

    // Время кэширования (в секундах)
    private const CACHE_TTL = 900; // 15 минут
    private const AGGREGATIONS_CACHE_TTL = 1800; // 30 минут для агрегаций

    // Оптимизированные приоритеты полей
    private const FIELD_BOOSTS = [
        // Точные совпадения - наивысший приоритет
        'sku.keyword' => 200.0,
        'id' => 150.0,

        // Частичные совпадения SKU
        'sku' => 100.0,
        'sku.autocomplete' => 80.0,

        // Название товара
        'name.keyword' => 60.0,
        'name' => 40.0,
        'name.autocomplete' => 30.0,

        // Дополнительные поля
        'manufacturer' => 25.0,
        'series.name' => 20.0,
        'categories.name' => 15.0,
        'description' => 10.0,
        'attributes.value' => 5.0,
        'search_tags' => 8.0,
    ];

    public function __construct(ElasticsearchService $elasticsearch)
    {
        $this->elasticsearch = $elasticsearch;
        $this->indexName = $this->elasticsearch->getIndexName('products');
    }

    /**
     * Основной поиск товаров - ТОЛЬКО из Elasticsearch
     */
    public function search(
        string $query,
        array $filters = [],
        array $sort = [],
        int $page = 1,
        int $perPage = 20,
        bool $includeInactive = false
    ): array {
        $cacheKey = $this->buildCacheKey('search', [
            'query' => $query,
            'filters' => $filters,
            'sort' => $sort,
            'page' => $page,
            'perPage' => $perPage,
            'includeInactive' => $includeInactive
        ]);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use (
            $query, $filters, $sort, $page, $perPage, $includeInactive
        ) {
            return $this->performSearch($query, $filters, $sort, $page, $perPage, $includeInactive);
        });
    }

    /**
     * Выполнить поиск в Elasticsearch
     */
    private function performSearch(
        string $query,
        array $filters,
        array $sort,
        int $page,
        int $perPage,
        bool $includeInactive
    ): array {
        $searchParams = [
            'index' => $this->indexName,
            'body' => [
                '_source' => [
                    'includes' => [
                        // Базовые поля товара
                        'id', 'sku', 'sku_org', 'upc', 'name', 'slug',
                        'price', 'quantity', 'quantity_remote', 'quantity_days',
                        'is_active', 'is_featured', 'status',
                        'views_count', 'sales_count', 'sort_order',
                        'vat_rate', 'created_at', 'updated_at',

                        // Производитель и серия
                        'manufacturer', 'series',

                        // Категории и атрибуты
                        'categories', 'attributes',

                        // Изображения и файлы
                        'main_image', 'images', 'files',

                        // Аналоги и аксессуары
                        'analogs', 'accessories',

                        // Описания и SEO
                        'description', 'full_description',
                        'meta_description', 'meta_keywords',

                        // Вычисляемые поля
                        'in_stock', 'available_remote', 'price_range',
                        'popularity_score', 'search_boost', 'search_tags'
                    ]
                ],
                'query' => $this->buildQuery($query, $filters, $includeInactive),
                'sort' => $this->buildSort($sort),
                'from' => ($page - 1) * $perPage,
                'size' => $perPage,
                'track_total_hits' => true,

                // Подсветка совпадений
                'highlight' => [
                    'fields' => [
                        'name' => ['fragment_size' => 100],
                        'description' => ['fragment_size' => 150],
                        'sku' => ['fragment_size' => 50],
                    ]
                ]
            ]
        ];

        try {
            $response = $this->elasticsearch->search($searchParams);

            return [
                'products' => $this->formatSearchResults($response['hits']['hits'] ?? []),
                'total' => $response['hits']['total']['value'] ?? 0,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil(($response['hits']['total']['value'] ?? 0) / $perPage),
                'aggregations' => $this->extractAggregations($response['aggregations'] ?? []),
                'search_time' => $response['took'] ?? 0,
                'max_score' => $response['hits']['max_score'] ?? 0,
            ];

        } catch (\Exception $e) {
            Log::error('Elasticsearch search error: ' . $e->getMessage(), [
                'query' => $query,
                'filters' => $filters,
                'page' => $page
            ]);

            return [
                'products' => [],
                'total' => 0,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => 0,
                'error' => 'Ошибка поиска'
            ];
        }
    }

    /**
     * Построить запрос Elasticsearch
     */
    private function buildQuery(string $query, array $filters, bool $includeInactive): array
    {
        $boolQuery = ['bool' => ['must' => [], 'filter' => []]];

        // Основной поисковый запрос
        if (!empty(trim($query))) {
            $boolQuery['bool']['must'][] = [
                'function_score' => [
                    'query' => [
                        'bool' => [
                            'should' => [
                                // Точное совпадение по ID
                                [
                                    'term' => [
                                        'id' => [
                                            'value' => is_numeric($query) ? (int)$query : 0,
                                            'boost' => self::FIELD_BOOSTS['id']
                                        ]
                                    ]
                                ],

                                // Точные совпадения
                                [
                                    'term' => [
                                        'sku.keyword' => [
                                            'value' => $query,
                                            'boost' => self::FIELD_BOOSTS['sku.keyword']
                                        ]
                                    ]
                                ],

                                // Мультиполевой поиск
                                [
                                    'multi_match' => [
                                        'query' => $query,
                                        'fields' => array_map(
                                            fn($field, $boost) => "{$field}^{$boost}",
                                            array_keys(self::FIELD_BOOSTS),
                                            self::FIELD_BOOSTS
                                        ),
                                        'type' => 'best_fields',
                                        'tie_breaker' => 0.3,
                                        'minimum_should_match' => '75%',
                                    ]
                                ],

                                // Поиск по частям (для составных запросов)
                                [
                                    'multi_match' => [
                                        'query' => $query,
                                        'fields' => ['name^2', 'description', 'search_tags'],
                                        'type' => 'phrase_prefix',
                                        'boost' => 0.5
                                    ]
                                ],
                            ]
                        ]
                    ],
                    'functions' => [
                        // Бустим по популярности
                        [
                            'field_value_factor' => [
                                'field' => 'popularity_score',
                                'factor' => 0.1,
                                'modifier' => 'log1p',
                                'missing' => 0
                            ]
                        ],
                        // Бустим товары в наличии
                        [
                            'filter' => ['term' => ['in_stock' => true]],
                            'weight' => 1.2
                        ],
                        // Бустим рекомендуемые товары
                        [
                            'filter' => ['term' => ['is_featured' => true]],
                            'weight' => 1.5
                        ],
                        // Пользовательский буст
                        [
                            'field_value_factor' => [
                                'field' => 'search_boost',
                                'factor' => 1.0,
                                'modifier' => 'none',
                                'missing' => 1
                            ]
                        ]
                    ],
                    'score_mode' => 'multiply',
                    'boost_mode' => 'multiply'
                ]
            ];
        } else {
            // Запрос без поискового терма - показываем все товары
            $boolQuery['bool']['must'][] = ['match_all' => (object)[]];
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
            if ($value === null || $value === '') {
                continue;
            }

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

                case 'category':
                case 'category_id':
                    $boolQuery['bool']['filter'][] = ['nested' => [
                        'path' => 'categories',
                        'query' => ['term' => ['categories.id' => (int)$value]]
                    ]];
                    break;

                case 'categories':
                    if (is_array($value)) {
                        $boolQuery['bool']['filter'][] = ['nested' => [
                            'path' => 'categories',
                            'query' => ['terms' => ['categories.id' => array_map('intval', $value)]]
                        ]];
                    }
                    break;

                case 'in_stock':
                    $boolQuery['bool']['filter'][] = ['term' => ['in_stock' => (bool)$value]];
                    break;

                case 'is_featured':
                    $boolQuery['bool']['filter'][] = ['term' => ['is_featured' => (bool)$value]];
                    break;

                case 'price_range':
                    $boolQuery['bool']['filter'][] = ['term' => ['price_range' => $value]];
                    break;

                case 'series':
                case 'series_id':
                    $boolQuery['bool']['filter'][] = ['term' => ['series.id' => (int)$value]];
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
                'in_stock' => ['order' => 'desc'],
                'created_at' => ['order' => 'desc']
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
                case 'created_at':
                case 'updated_at':
                    $esSort[$field] = ['order' => $direction];
                    break;
                case 'popularity':
                    $esSort['popularity_score'] = ['order' => $direction];
                    break;
                case 'views':
                    $esSort['views_count'] = ['order' => $direction];
                    break;
                case 'sales':
                    $esSort['sales_count'] = ['order' => $direction];
                    break;
                case 'relevance':
                default:
                    $esSort['_score'] = ['order' => 'desc'];
                    break;
            }
        }

        return $esSort;
    }

    /**
     * Форматировать результаты поиска
     */
    private function formatSearchResults(array $hits): array
    {
        $products = [];

        foreach ($hits as $hit) {
            $source = $hit['_source'] ?? [];

            // Товар уже содержит ВСЕ необходимые данные из ES
            $product = [
                // Базовая информация
                'id' => $source['id'] ?? 0,
                'sku' => $source['sku'] ?? '',
                'sku_org' => $source['sku_org'] ?? '',
                'upc' => $source['upc'] ?? '',
                'name' => $source['name'] ?? '',
                'slug' => $source['slug'] ?? '',
                'description' => $source['description'] ?? '',

                // Цены и количество
                'price' => $source['price'] ?? 0,
                'vat_rate' => $source['vat_rate'] ?? 0,
                'quantity' => $source['quantity'] ?? 0,
                'quantity_remote' => $source['quantity_remote'] ?? 0,
                'quantity_days' => $source['quantity_days'] ?? 0,

                // Статусы
                'is_active' => $source['is_active'] ?? false,
                'is_featured' => $source['is_featured'] ?? false,
                'status' => $source['status'] ?? false,
                'in_stock' => $source['in_stock'] ?? false,
                'available_remote' => $source['available_remote'] ?? false,

                // Статистика
                'views_count' => $source['views_count'] ?? 0,
                'sales_count' => $source['sales_count'] ?? 0,
                'sort_order' => $source['sort_order'] ?? 0,
                'popularity_score' => $source['popularity_score'] ?? 0,

                // Связанные данные
                'manufacturer' => $source['manufacturer'] ?? null,
                'series' => $source['series'] ?? null,
                'categories' => $source['categories'] ?? [],
                'attributes' => $source['attributes'] ?? [],

                // Изображения и файлы
                'main_image' => $source['main_image'] ?? null,
                'images' => $source['images'] ?? [],
                'files' => $source['files'] ?? [],

                // Связанные товары
                'analogs' => $source['analogs'] ?? [],
                'accessories' => $source['accessories'] ?? [],

                // SEO и описания
                'full_description' => $source['full_description'] ?? '',
                'meta_description' => $source['meta_description'] ?? '',
                'meta_keywords' => $source['meta_keywords'] ?? '',

                // Системные поля
                'created_at' => $source['created_at'] ?? null,
                'updated_at' => $source['updated_at'] ?? null,
                'price_range' => $source['price_range'] ?? '',

                // Поисковые данные
                '_score' => $hit['_score'] ?? 0,
                '_highlights' => $hit['highlight'] ?? [],
            ];

            $products[] = $product;
        }

        return $products;
    }

    /**
     * Поиск по SKU
     */
    public function searchBySku(string $sku): ?array
    {
        $cacheKey = $this->buildCacheKey('sku', ['sku' => $sku]);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($sku) {
            $searchParams = [
                'index' => $this->indexName,
                'body' => [
                    'query' => [
                        'bool' => [
                            'should' => [
                                ['term' => ['sku.keyword' => $sku]],
                                ['term' => ['sku_org' => $sku]],
                                ['term' => ['upc' => $sku]],
                            ],
                            'minimum_should_match' => 1,
                            'filter' => [
                                ['term' => ['is_active' => true]]
                            ]
                        ]
                    ],
                    'size' => 1
                ]
            ];

            try {
                $response = $this->elasticsearch->search($searchParams);
                $hits = $response['hits']['hits'] ?? [];

                if (empty($hits)) {
                    return null;
                }

                return $this->formatSearchResults($hits)[0] ?? null;

            } catch (\Exception $e) {
                Log::error('SKU search error: ' . $e->getMessage(), ['sku' => $sku]);
                return null;
            }
        });
    }

    /**
     * Автодополнение
     */
    public function autocomplete(string $query, int $limit = 10): array
    {
        $cacheKey = $this->buildCacheKey('autocomplete', [
            'query' => $query,
            'limit' => $limit
        ]);

        return Cache::remember($cacheKey, self::CACHE_TTL / 2, function () use ($query, $limit) {
            $searchParams = [
                'index' => $this->indexName,
                'body' => [
                    '_source' => ['id', 'sku', 'name', 'price', 'main_image', 'manufacturer'],
                    'query' => [
                        'multi_match' => [
                            'query' => $query,
                            'fields' => [
                                'sku.autocomplete^3',
                                'name.autocomplete^2',
                                'manufacturer^1'
                            ],
                            'type' => 'phrase_prefix'
                        ]
                    ],
                    'size' => $limit
                ]
            ];

            try {
                $response = $this->elasticsearch->search($searchParams);
                return $this->formatSearchResults($response['hits']['hits'] ?? []);
            } catch (\Exception $e) {
                Log::error('Autocomplete error: ' . $e->getMessage(), ['query' => $query]);
                return [];
            }
        });
    }

    /**
     * Получить агрегации для фильтров
     */
    public function getAggregations(string $query = '', array $filters = []): array
    {
        $cacheKey = $this->buildCacheKey('aggregations', [
            'query' => $query,
            'filters' => $filters
        ]);

        return Cache::remember($cacheKey, self::AGGREGATIONS_CACHE_TTL, function () use ($query, $filters) {
            $searchParams = [
                'index' => $this->indexName,
                'body' => [
                    'size' => 0,
                    'query' => $this->buildQuery($query, $filters, false),
                    'aggs' => [
                        'manufacturers' => [
                            'terms' => [
                                'field' => 'manufacturer.keyword',
                                'size' => 100
                            ]
                        ],
                        'categories' => [
                            'nested' => [
                                'path' => 'categories'
                            ],
                            'aggs' => [
                                'category_list' => [
                                    'terms' => [
                                        'field' => 'categories.name.keyword',
                                        'size' => 100
                                    ]
                                ]
                            ]
                        ],
                        'price_ranges' => [
                            'terms' => [
                                'field' => 'price_range',
                                'size' => 10
                            ]
                        ],
                        'price_stats' => [
                            'stats' => [
                                'field' => 'price'
                            ]
                        ],
                        'in_stock_count' => [
                            'filter' => [
                                'term' => ['in_stock' => true]
                            ]
                        ]
                    ]
                ]
            ];

            try {
                $response = $this->elasticsearch->search($searchParams);
                return $this->extractAggregations($response['aggregations'] ?? []);
            } catch (\Exception $e) {
                Log::error('Aggregations error: ' . $e->getMessage());
                return [];
            }
        });
    }

    /**
     * Извлечь агрегации из ответа
     */
    private function extractAggregations(array $aggregations): array
    {
        return [
            'manufacturers' => array_map(
                fn($bucket) => [
                    'name' => $bucket['key'],
                    'count' => $bucket['doc_count']
                ],
                $aggregations['manufacturers']['buckets'] ?? []
            ),
            'categories' => array_map(
                fn($bucket) => [
                    'name' => $bucket['key'],
                    'count' => $bucket['doc_count']
                ],
                $aggregations['categories']['category_list']['buckets'] ?? []
            ),
            'price_ranges' => array_map(
                fn($bucket) => [
                    'range' => $bucket['key'],
                    'count' => $bucket['doc_count']
                ],
                $aggregations['price_ranges']['buckets'] ?? []
            ),
            'price_stats' => $aggregations['price_stats'] ?? [],
            'in_stock_count' => $aggregations['in_stock_count']['doc_count'] ?? 0,
        ];
    }

    /**
     * Построить ключ кэша
     */
    private function buildCacheKey(string $type, array $params): string
    {
        $hash = md5(serialize($params));
        return "elastic_search:{$type}:{$hash}";
    }

    /**
     * Очистить кэш поиска
     */
    public function clearCache(): void
    {
        // В реальном проекте здесь нужна более умная очистка кэша
        Cache::flush();
    }
}