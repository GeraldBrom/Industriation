<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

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
     * Основной метод поиска товаров
     */
    public function search(
        string $query,
        array $filters = [],
        array $sort = [],
        int $page = 1,
        int $perPage = 20,
        bool $includeInactive = false
    ): array {
        $searchQuery = $this->buildSearchQuery($query, $filters, $sort, $page, $perPage, $includeInactive);
        
        $response = $this->elasticsearch->search($this->indexName, $searchQuery);
        
        return $this->formatSearchResponse($response, $page, $perPage);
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
     * Построить поисковый запрос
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

        $this->applyFilters($searchQuery, $filters);

        $response = $this->elasticsearch->search($this->indexName, $searchQuery);
        
        return $response['aggregations'] ?? [];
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
        $slug = \Str::slug($manufacturer);
        return "/search?manufacturer=" . urlencode($manufacturer);
    }

    /**
     * Генерировать URL для категории
     */
    private function generateCategoryUrl(string $categoryName): string
    {
        $slug = \Str::slug($categoryName);
        return "/search?category=" . urlencode($categoryName);
    }
}

