<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class CategorySearchService
{
    private ElasticsearchService $elasticsearch;
    private string $indexName;

    public function __construct(ElasticsearchService $elasticsearch)
    {
        $this->elasticsearch = $elasticsearch;
        $this->indexName = $this->elasticsearch->getIndexName('categories');
    }

    /**
     * Поиск категорий
     */
    public function search(
        string $query,
        array $filters = [],
        array $sort = [],
        int $page = 1,
        int $perPage = 20,
        bool $includeInactive = false
    ): array {
        try {
            $cacheKey = $this->generateCacheKey('search', [
                'query' => $query,
                'filters' => $filters,
                'sort' => $sort,
                'page' => $page,
                'perPage' => $perPage,
                'includeInactive' => $includeInactive
            ]);

            return Cache::remember($cacheKey, 300, function () use ($query, $filters, $sort, $page, $perPage, $includeInactive) {
                $searchBody = $this->buildSearchQuery($query, $filters, $sort, $page, $perPage, $includeInactive);

                $response = $this->elasticsearch->search($this->indexName, $searchBody);

                return $this->formatSearchResponse($response, $page, $perPage);
            });

        } catch (\Exception $e) {
            Log::error('Ошибка поиска категорий', [
                'query' => $query,
                'filters' => $filters,
                'error' => $e->getMessage()
            ]);

            return $this->getEmptyResponse($page, $perPage);
        }
    }

    /**
     * Автодополнение для категорий
     */
    public function autocomplete(string $query, int $limit = 10): array
    {
        try {
            if (strlen($query) < 2) {
                return [];
            }

            $cacheKey = $this->generateCacheKey('autocomplete', ['query' => $query, 'limit' => $limit]);

            return Cache::remember($cacheKey, 600, function () use ($query, $limit) {
                // Используем обычный поиск вместо suggest API для простоты
                $searchBody = [
                    'size' => $limit,
                    'query' => [
                        'bool' => [
                            'must' => [
                                [
                                    'bool' => [
                                        'should' => [
                                            // Точное совпадение
                                            [
                                                'multi_match' => [
                                                    'query' => $query,
                                                    'fields' => ['name^5', 'description'],
                                                    'type' => 'phrase'
                                                ]
                                            ],
                                            // Морфологический поиск
                                            [
                                                'multi_match' => [
                                                    'query' => $query,
                                                    'fields' => ['name^3', 'description^1'],
                                                    'type' => 'best_fields',
                                                    'fuzziness' => 'AUTO',
                                                    'operator' => 'or'
                                                ]
                                            ],
                                            // Автодополнение
                                            [
                                                'multi_match' => [
                                                    'query' => $query,
                                                    'fields' => ['name.autocomplete^2'],
                                                    'type' => 'phrase_prefix'
                                                ]
                                            ],
                                            // Поиск по частичному совпадению
                                            [
                                                'wildcard' => [
                                                    'name' => [
                                                        'value' => "*{$query}*",
                                                        'boost' => 1.0
                                                    ]
                                                ]
                                            ]
                                        ],
                                        'minimum_should_match' => 1
                                    ]
                                ],
                                ['term' => ['is_active' => true]]
                            ]
                        ]
                    ],
                    'sort' => [
                        ['_score' => ['order' => 'desc']],
                        ['is_featured' => ['order' => 'desc']],
                        ['products_count' => ['order' => 'desc']]
                    ],
                    '_source' => ['id', 'name', 'slug', 'products_count']
                ];

                $response = $this->elasticsearch->search($this->indexName, $searchBody);

                return $this->formatSimpleAutocompleteResponse($response);
            });

        } catch (\Exception $e) {
            Log::error('Ошибка автодополнения категорий', [
                'query' => $query,
                'error' => $e->getMessage()
            ]);

            return [];
        }
    }

    /**
     * Поиск категории по slug
     */
    public function searchBySlug(string $slug): ?array
    {
        try {
            $cacheKey = $this->generateCacheKey('by_slug', ['slug' => $slug]);

            return Cache::remember($cacheKey, 1800, function () use ($slug) {
                $searchBody = [
                    'size' => 1,
                    'query' => [
                        'bool' => [
                            'must' => [
                                ['term' => ['slug' => $slug]],
                                ['term' => ['is_active' => true]]
                            ]
                        ]
                    ]
                ];

                $response = $this->elasticsearch->search($this->indexName, $searchBody);

                if (empty($response['hits']['hits'])) {
                    return null;
                }

                return $response['hits']['hits'][0]['_source'];
            });

        } catch (\Exception $e) {
            Log::error('Ошибка поиска категории по slug', [
                'slug' => $slug,
                'error' => $e->getMessage()
            ]);

            return null;
        }
    }

    /**
     * Получить популярные категории
     */
    public function getPopularCategories(int $limit = 10): array
    {
        try {
            $cacheKey = $this->generateCacheKey('popular', ['limit' => $limit]);

            return Cache::remember($cacheKey, 3600, function () use ($limit) {
                $searchBody = [
                    'size' => $limit,
                    'query' => [
                        'bool' => [
                            'must' => [
                                ['term' => ['is_active' => true]]
                            ]
                        ]
                    ],
                    'sort' => [
                        ['products_count' => ['order' => 'desc']],
                        ['is_featured' => ['order' => 'desc']],
                        ['sort_order' => ['order' => 'asc']]
                    ]
                ];

                $response = $this->elasticsearch->search($this->indexName, $searchBody);

                return array_map(function ($hit) {
                    return $hit['_source'];
                }, $response['hits']['hits'] ?? []);
            });

        } catch (\Exception $e) {
            Log::error('Ошибка получения популярных категорий', [
                'limit' => $limit,
                'error' => $e->getMessage()
            ]);

            return [];
        }
    }

    /**
     * Получить категории верхнего уровня
     */
    public function getRootCategories(int $limit = 20): array
    {
        try {
            $cacheKey = $this->generateCacheKey('root', ['limit' => $limit]);

            return Cache::remember($cacheKey, 3600, function () use ($limit) {
                $searchBody = [
                    'size' => $limit,
                    'query' => [
                        'bool' => [
                            'must' => [
                                ['term' => ['is_active' => true]],
                                ['bool' => [
                                    'must_not' => [
                                        ['exists' => ['field' => 'parent_id']]
                                    ]
                                ]]
                            ]
                        ]
                    ],
                    'sort' => [
                        ['sort_order' => ['order' => 'asc']],
                        ['name.keyword' => ['order' => 'asc']]
                    ]
                ];

                $response = $this->elasticsearch->search($this->indexName, $searchBody);

                return array_map(function ($hit) {
                    return $hit['_source'];
                }, $response['hits']['hits'] ?? []);
            });

        } catch (\Exception $e) {
            Log::error('Ошибка получения корневых категорий', [
                'limit' => $limit,
                'error' => $e->getMessage()
            ]);

            return [];
        }
    }

    /**
     * Построение поискового запроса
     */
    private function buildSearchQuery(
        string $query,
        array $filters,
        array $sort,
        int $page,
        int $perPage,
        bool $includeInactive
    ): array {
        $from = ($page - 1) * $perPage;

        $searchBody = [
            'from' => $from,
            'size' => $perPage,
            'query' => [
                'bool' => [
                    'must' => [],
                    'filter' => []
                ]
            ]
        ];

        // Добавляем фильтр активности
        if (!$includeInactive) {
            $searchBody['query']['bool']['filter'][] = ['term' => ['is_active' => true]];
        }

        // Обработка текстового запроса
        if (!empty($query)) {
            $searchBody['query']['bool']['must'][] = [
                'multi_match' => [
                    'query' => $query,
                    'fields' => [
                        'name^3',
                        'name.autocomplete^2',
                        'description',
                        'search_tags',
                        'full_path^2',
                        'parent.name',
                        'children.name'
                    ],
                    'type' => 'best_fields',
                    'fuzziness' => 'AUTO',
                    'operator' => 'and'
                ]
            ];
        } else {
            $searchBody['query']['bool']['must'][] = ['match_all' => (object)[]];
        }

        // Обработка фильтров
        foreach ($filters as $field => $value) {
            if (is_array($value)) {
                $searchBody['query']['bool']['filter'][] = ['terms' => [$field => $value]];
            } else {
                $searchBody['query']['bool']['filter'][] = ['term' => [$field => $value]];
            }
        }

        // Обработка сортировки
        if (!empty($sort)) {
            $searchBody['sort'] = $this->buildSortClause($sort);
        } else {
            // Сортировка по умолчанию
            if (!empty($query)) {
                $searchBody['sort'] = [
                    ['_score' => ['order' => 'desc']],
                    ['is_featured' => ['order' => 'desc']],
                    ['products_count' => ['order' => 'desc']],
                    ['sort_order' => ['order' => 'asc']]
                ];
            } else {
                $searchBody['sort'] = [
                    ['is_featured' => ['order' => 'desc']],
                    ['sort_order' => ['order' => 'asc']],
                    ['name.keyword' => ['order' => 'asc']]
                ];
            }
        }

        return $searchBody;
    }

    /**
     * Построение клаузулы сортировки
     */
    private function buildSortClause(array $sort): array
    {
        $sortClause = [];

        foreach ($sort as $field => $order) {
            if (in_array($field, ['name', 'created_at', 'updated_at', 'sort_order', 'products_count'])) {
                $sortClause[] = [$field => ['order' => strtolower($order)]];
            }
        }

        return $sortClause;
    }

    /**
     * Форматирование ответа поиска
     */
    private function formatSearchResponse(array $response, int $page, int $perPage): array
    {
        $hits = $response['hits']['hits'] ?? [];
        $total = $response['hits']['total']['value'] ?? 0;

        $categories = array_map(function ($hit) {
            $category = $hit['_source'];
            $category['_score'] = $hit['_score'] ?? 0;
            return $category;
        }, $hits);

        return [
            'data' => $categories,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => (int) ceil($total / $perPage),
                'from' => ($page - 1) * $perPage + 1,
                'to' => min($page * $perPage, $total)
            ]
        ];
    }

    /**
     * Форматирование ответа автодополнения (suggest API)
     */
    private function formatAutocompleteResponse(array $response): array
    {
        $suggestions = $response['suggest']['category_suggest'][0]['options'] ?? [];

        return array_map(function ($suggestion) {
            $source = $suggestion['_source'];
            return [
                'text' => $source['name'],
                'type' => 'category',
                'id' => $source['id'],
                'slug' => $source['slug'],
                'products_count' => $source['products_count'] ?? 0,
                'url' => $this->generateCategoryUrl($source)
            ];
        }, $suggestions);
    }

    /**
     * Форматирование простого ответа автодополнения (обычный поиск)
     */
    private function formatSimpleAutocompleteResponse(array $response): array
    {
        $hits = $response['hits']['hits'] ?? [];

        return array_map(function ($hit) {
            $source = $hit['_source'];
            return [
                'text' => $source['name'],
                'type' => 'category',
                'id' => $source['id'],
                'slug' => $source['slug'],
                'count' => $source['products_count'] ?? 0,
                'url' => $this->generateCategoryUrl($source)
            ];
        }, $hits);
    }

    /**
     * Генерация URL категории
     */
    private function generateCategoryUrl(array $category): string
    {
        try {
            if (!empty($category['slug'])) {
                return route('catalog.category', ['slug' => $category['slug']]);
            }
            return route('category.show', ['id' => $category['id']]);
        } catch (\Exception $e) {
            return "/category/{$category['id']}";
        }
    }

    /**
     * Пустой ответ
     */
    private function getEmptyResponse(int $page, int $perPage): array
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
            ]
        ];
    }

    /**
     * Генерация ключа кэша
     */
    private function generateCacheKey(string $type, array $params): string
    {
        return 'category_search:' . $type . ':' . md5(json_encode($params));
    }

    /**
     * Получение статистики индекса
     */
    public function getIndexStats(): array
    {
        try {
            return $this->elasticsearch->getIndexStats($this->indexName);
        } catch (\Exception $e) {
            Log::error('Ошибка получения статистики индекса категорий', [
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Очистка кэша
     */
    public function clearCache(?string $query = null): void
    {
        if ($query) {
            Cache::forget($this->generateCacheKey('search', ['query' => $query]));
            Cache::forget($this->generateCacheKey('autocomplete', ['query' => $query]));
        } else {
            // Очищаем весь кэш категорий
            Cache::flush(); // Это очистит весь кэш, можно улучшить с тегами
        }
    }

    /**
     * Получение статистики кэша
     */
    public function getCacheStats(): array
    {
        return [
            'cache_enabled' => true,
            'cache_driver' => config('cache.default'),
            'ttl_search' => 300,
            'ttl_autocomplete' => 600,
            'ttl_popular' => 3600
        ];
    }
}