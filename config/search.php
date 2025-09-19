<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Search Configuration
    |--------------------------------------------------------------------------
    |
    | Конфигурация системы поиска Elasticsearch
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Autocomplete Settings
    |--------------------------------------------------------------------------
    |
    | Настройки автодополнения для поисковой строки
    |
    */
    'autocomplete' => [
        'min_length' => env('SEARCH_AUTOCOMPLETE_MIN_LENGTH', 4), // Минимальная длина запроса
        'max_suggestions' => env('SEARCH_AUTOCOMPLETE_MAX_SUGGESTIONS', 10), // Максимум подсказок
        'cache_ttl' => env('SEARCH_AUTOCOMPLETE_CACHE_TTL', 300), // TTL кэша в секундах (5 минут)
        'popular_queries_count' => env('SEARCH_POPULAR_QUERIES_COUNT', 8),
        'popular_categories_count' => env('SEARCH_POPULAR_CATEGORIES_COUNT', 6),
    ],

    /*
    |--------------------------------------------------------------------------
    | Search Cache Settings
    |--------------------------------------------------------------------------
    |
    | Настройки кэширования результатов поиска
    |
    */
    'cache' => [
        // Основной кэш результатов поиска
        'search_results_ttl' => env('SEARCH_CACHE_TTL', 900), // 15 минут

        // Кэш страниц пагинации
        'page_cache_ttl' => env('SEARCH_PAGE_CACHE_TTL', 300), // 5 минут

        // Кэш изображений товаров
        'images_cache_ttl' => env('SEARCH_IMAGES_CACHE_TTL', 1800), // 30 минут

        // Кэш популярных данных (запросы и категории)
        'popular_data_ttl' => env('SEARCH_POPULAR_CACHE_TTL', 3600), // 1 час

        // Префикс ключей кэша
        'key_prefix' => env('SEARCH_CACHE_PREFIX', 'search_'),

        // Использовать ли кэширование вообще
        'enabled' => env('SEARCH_CACHE_ENABLED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Elasticsearch Query Optimization
    |--------------------------------------------------------------------------
    |
    | Настройки для оптимизации запросов к Elasticsearch
    |
    */
    'elasticsearch' => [
        // Максимальное количество результатов для полного поиска
        'max_full_search_size' => env('ES_MAX_FULL_SEARCH_SIZE', 1000),

        // Максимальное количество результатов для каталога
        'max_catalog_size' => env('ES_MAX_CATALOG_SIZE', 500),

        // Время жизни scroll контекста
        'scroll_timeout' => env('ES_SCROLL_TIMEOUT', '5m'),

        // Максимальное количество итераций scroll
        'max_scroll_iterations' => env('ES_MAX_SCROLL_ITERATIONS', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Performance Settings
    |--------------------------------------------------------------------------
    |
    | Настройки производительности
    |
    */
    'performance' => [
        // Использовать ли оптимизированные запросы
        'use_optimized_queries' => env('SEARCH_USE_OPTIMIZED', true),

        // Включить ли дебаг информацию в логи
        'debug_enabled' => env('SEARCH_DEBUG_ENABLED', false),

        // Логировать медленные запросы (в миллисекундах)
        'slow_query_threshold' => env('SEARCH_SLOW_QUERY_THRESHOLD', 1000),

        // Максимальное время выполнения запроса (в секундах)
        'max_execution_time' => env('SEARCH_MAX_EXECUTION_TIME', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Search Results Configuration
    |--------------------------------------------------------------------------
    |
    | Settings for search results display
    |
    */
    'results' => [
        'per_page' => env('SEARCH_RESULTS_PER_PAGE', 20),
        'max_per_page' => env('SEARCH_RESULTS_MAX_PER_PAGE', 100),
        'sort_field' => env('SEARCH_DEFAULT_SORT', '_score'),
        'sort_direction' => env('SEARCH_DEFAULT_SORT_DIR', 'desc'),
        
        // Максимальное количество товаров в результатах поиска
        'max_results_limit' => env('SEARCH_MAX_RESULTS_LIMIT', 1000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Fallback Data
    |--------------------------------------------------------------------------
    |
    | Данные по умолчанию, если реальные данные недоступны
    |
    */
    'fallback' => [
        'popular_queries' => [
            'подшипники',
            'уплотнители',
            'ремни',
            'цепи',
            'фильтры',
            'насосы',
            'клапаны',
            'муфты'
        ],

        'popular_categories' => [
            ['id' => 1, 'name' => 'Подшипники', 'count' => 1250],
            ['id' => 2, 'name' => 'Уплотнители', 'count' => 890],
            ['id' => 3, 'name' => 'Ремни и цепи', 'count' => 650],
            ['id' => 4, 'name' => 'Фильтры', 'count' => 420],
            ['id' => 5, 'name' => 'Насосы', 'count' => 350],
            ['id' => 6, 'name' => 'Клапаны', 'count' => 280]
        ]
    ]
];
