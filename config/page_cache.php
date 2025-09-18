<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Page Cache Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains configuration for page caching system.
    | You can enable/disable caching and configure different cache strategies
    | for different types of pages.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Enable Page Caching
    |--------------------------------------------------------------------------
    |
    | Set to false to disable page caching entirely
    |
    */
    'enabled' => env('PAGE_CACHE_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Cache Store
    |--------------------------------------------------------------------------
    |
    | Specify which cache store to use for page caching.
    | Leave null to use the default cache store.
    |
    */
    'store' => env('PAGE_CACHE_STORE', null),

    /*
    |--------------------------------------------------------------------------
    | Default TTL
    |--------------------------------------------------------------------------
    |
    | Default time-to-live for cached pages in minutes
    |
    */
    'default_ttl' => env('PAGE_CACHE_DEFAULT_TTL', 60),

    /*
    |--------------------------------------------------------------------------
    | Cache Key Prefix
    |--------------------------------------------------------------------------
    |
    | Prefix for all page cache keys
    |
    */
    'key_prefix' => env('PAGE_CACHE_KEY_PREFIX', 'page_cache:'),

    /*
    |--------------------------------------------------------------------------
    | Cacheable HTTP Methods
    |--------------------------------------------------------------------------
    |
    | HTTP methods that are allowed to be cached
    |
    */
    'cacheable_methods' => ['GET', 'HEAD'],

    /*
    |--------------------------------------------------------------------------
    | Cacheable Status Codes
    |--------------------------------------------------------------------------
    |
    | HTTP status codes that are allowed to be cached
    |
    */
    'cacheable_status_codes' => [200, 301, 302, 404],

    /*
    |--------------------------------------------------------------------------
    | Allowed Query Parameters
    |--------------------------------------------------------------------------
    |
    | Query parameters that are allowed in cacheable requests.
    | Requests with other parameters will not be cached.
    |
    */
    'allowed_query_params' => ['page', 'per_page', 'sort', 'order', 'limit'],

    /*
    |--------------------------------------------------------------------------
    | Exclude Paths
    |--------------------------------------------------------------------------
    |
    | Paths that should never be cached (supports wildcards)
    |
    */
    'exclude_paths' => [
        '/api/admin/*',
        '/api/auth/*', 
        '/api/user/*',
        '/api/cart/*',
        '/api/checkout/*',
        '/api/orders/*',
        '/health',
        '/api/info',
    ],

    /*
    |--------------------------------------------------------------------------
    | Page Type Configurations
    |--------------------------------------------------------------------------
    |
    | Different cache configurations for different types of pages
    |
    */
    'page_configs' => [
        'catalog' => [
            'ttl' => (int) env('PAGE_CACHE_CATALOG_TTL', 360), // 6 часов
            'vary_by_auth' => true,
            'vary_by_lang' => true,
            'tags' => ['catalog', 'products'],
            'patterns' => ['/api/catalog', '/api/catalog/'],
        ],
        
        'category' => [
            'ttl' => (int) env('PAGE_CACHE_CATEGORY_TTL', 180), // 3 часа
            'vary_by_auth' => true,
            'vary_by_lang' => true,
            'tags' => ['catalog', 'categories'],
            'patterns' => ['/api/catalog/categories/*'],
        ],
        
        'product' => [
            'ttl' => (int) env('PAGE_CACHE_PRODUCT_TTL', 240), // 4 часа
            'vary_by_auth' => true,
            'vary_by_lang' => true,
            'tags' => ['products'],
            'patterns' => ['/api/catalog/products/*', '/api/products/*'],
        ],
        
        'manufacturer' => [
            'ttl' => (int) env('PAGE_CACHE_MANUFACTURER_TTL', 420), // 7 часов
            'vary_by_auth' => false,
            'vary_by_lang' => true,
            'tags' => ['manufacturers'],
            'patterns' => ['/api/manufacturers/*'],
        ],
        
        'search' => [
            'ttl' => (int) env('PAGE_CACHE_SEARCH_TTL', 30), // 30 минут
            'vary_by_auth' => true,
            'vary_by_lang' => true,
            'tags' => ['search'],
            'patterns' => ['/api/catalog/search', '/api/search', '/api/catalog/products/search'],
        ],
        
        'filters' => [
            'ttl' => (int) env('PAGE_CACHE_FILTERS_TTL', 90), // 1.5 часа
            'vary_by_auth' => false,
            'vary_by_lang' => true,
            'tags' => ['filters', 'catalog'],
            'patterns' => ['/api/catalog/filters/*'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Warming
    |--------------------------------------------------------------------------
    |
    | Configuration for cache warming (pre-loading popular pages)
    |
    */
    'warming' => [
        'enabled' => env('PAGE_CACHE_WARMING_ENABLED', false),
        'urls' => [
            // Добавьте URL для прогрева кэша
            '/api/catalog',
            '/api/catalog/categories',
            '/api/manufacturers',
        ],
        'concurrent_requests' => env('PAGE_CACHE_WARMING_CONCURRENT', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Statistics
    |--------------------------------------------------------------------------
    |
    | Enable statistics collection for cache performance monitoring
    |
    */
    'statistics' => [
        'enabled' => env('PAGE_CACHE_STATS_ENABLED', true),
        'ttl_days' => env('PAGE_CACHE_STATS_TTL_DAYS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Debug Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, adds debug headers to responses
    |
    */
    'debug' => env('PAGE_CACHE_DEBUG', false),

];
