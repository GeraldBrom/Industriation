<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Elasticsearch Configuration
    |--------------------------------------------------------------------------
    |
    | Настройки подключения к Elasticsearch
    |
    */

    'host' => env('ELASTICSEARCH_HOST', 'localhost'),
    'port' => env('ELASTICSEARCH_PORT', 9200),
    'scheme' => env('ELASTICSEARCH_SCHEME', 'http'),
    'user' => env('ELASTICSEARCH_USER'),
    'password' => env('ELASTICSEARCH_PASS'),
    'index_prefix' => env('ELASTICSEARCH_INDEX_PREFIX', 'industriation_'),
    'timeout' => env('ELASTICSEARCH_TIMEOUT', 120),
    'connect_timeout' => env('ELASTICSEARCH_CONNECT_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Index Settings
    |--------------------------------------------------------------------------
    |
    | Настройки индексов Elasticsearch
    |
    */

    'indices' => [
        'products' => [
            'settings' => [
                'number_of_shards' => 1,
                'number_of_replicas' => 0,
                'max_result_window' => 10000,
                
                // Оптимизация для переиндексации
                'refresh_interval' => '30s',
                'index.translog.flush_threshold_size' => '1gb',
                'index.translog.sync_interval' => '30s',
                'index.merge.policy.max_merge_at_once' => 5,
                'index.merge.policy.segments_per_tier' => 5,
                
                'analysis' => [
                    'analyzer' => [
                        'russian_analyzer' => [
                            'type' => 'custom',
                            'tokenizer' => 'standard',
                            'filter' => [
                                'lowercase',
                                'russian_stop',
                                'asciifolding'
                            ]
                        ],
                        'sku_analyzer' => [
                            'type' => 'custom',
                            'tokenizer' => 'keyword',
                            'filter' => [
                                'lowercase',
                                'asciifolding'
                            ]
                        ],
                        'autocomplete_analyzer' => [
                            'type' => 'custom',
                            'tokenizer' => 'standard',
                            'filter' => [
                                'lowercase',
                                'autocomplete_filter',
                                'asciifolding'
                            ]
                        ],
                        'search_analyzer' => [
                            'type' => 'custom',
                            'tokenizer' => 'standard',
                            'filter' => [
                                'lowercase',
                                'asciifolding'
                            ]
                        ]
                    ],
                    'filter' => [
                        'russian_stop' => [
                            'type' => 'stop',
                            'stopwords' => '_russian_'
                        ],
                        'autocomplete_filter' => [
                            'type' => 'edge_ngram',
                            'min_gram' => 2,
                            'max_gram' => 20
                        ]
                    ]
                ]
            ],
            'mappings' => [
                'properties' => [
                    'id' => [
                        'type' => 'long'
                    ],
                    'sku' => [
                        'type' => 'text',
                        'analyzer' => 'sku_analyzer',
                        'fields' => [
                            'keyword' => [
                                'type' => 'keyword'
                            ],
                            'autocomplete' => [
                                'type' => 'text',
                                'analyzer' => 'autocomplete_analyzer',
                                'search_analyzer' => 'search_analyzer'
                            ]
                        ]
                    ],
                    'name' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer',
                        'fields' => [
                            'keyword' => [
                                'type' => 'keyword'
                            ],
                            'autocomplete' => [
                                'type' => 'text',
                                'analyzer' => 'autocomplete_analyzer',
                                'search_analyzer' => 'search_analyzer'
                            ]
                        ]
                    ],
                    'description' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    'price' => [
                        'type' => 'double'
                    ],
                    'quantity' => [
                        'type' => 'integer'
                    ],
                    'is_active' => [
                        'type' => 'boolean'
                    ],
                    'is_featured' => [
                        'type' => 'boolean'
                    ],
                    'manufacturer' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer',
                        'fields' => [
                            'keyword' => [
                                'type' => 'keyword'
                            ]
                        ]
                    ],
                    'categories' => [
                        'type' => 'nested',
                        'properties' => [
                            'id' => [
                                'type' => 'long'
                            ],
                            'name' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer',
                                'fields' => [
                                    'keyword' => [
                                        'type' => 'keyword'
                                    ]
                                ]
                            ],
                            'slug' => [
                                'type' => 'keyword'
                            ]
                        ]
                    ],
                    'attributes' => [
                        'type' => 'nested',
                        'properties' => [
                            'name' => [
                                'type' => 'keyword'
                            ],
                            'value' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer',
                                'fields' => [
                                    'keyword' => [
                                        'type' => 'keyword'
                                    ]
                                ]
                            ]
                        ]
                    ],
                    'views_count' => [
                        'type' => 'integer'
                    ],
                    'sales_count' => [
                        'type' => 'integer'
                    ],
                    'created_at' => [
                        'type' => 'date'
                    ],
                    'updated_at' => [
                        'type' => 'date'
                    ],
                    'suggest' => [
                        'type' => 'completion',
                        'analyzer' => 'russian_analyzer',
                        'preserve_separators' => true,
                        'preserve_position_increments' => true,
                        'max_input_length' => 50
                    ],
                    // Расширенные поля для полной информации о товаре
                    'slug' => [
                        'type' => 'keyword'
                    ],
                    'sku_org' => [
                        'type' => 'keyword'
                    ],
                    'upc' => [
                        'type' => 'keyword'
                    ],
                    'vat_rate' => [
                        'type' => 'double'
                    ],
                    'quantity_remote' => [
                        'type' => 'integer'
                    ],
                    'quantity_days' => [
                        'type' => 'integer'
                    ],
                    'sort_order' => [
                        'type' => 'integer'
                    ],
                    'status' => [
                        'type' => 'boolean'
                    ],
                    // Серия товара
                    'series' => [
                        'type' => 'object',
                        'properties' => [
                            'id' => ['type' => 'long'],
                            'name' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer',
                                'fields' => [
                                    'keyword' => ['type' => 'keyword']
                                ]
                            ],
                            'slug' => ['type' => 'keyword']
                        ]
                    ],
                    // Изображения товара
                    'images' => [
                        'type' => 'nested',
                        'properties' => [
                            'id' => ['type' => 'long'],
                            'filename' => ['type' => 'keyword'],
                            'path' => ['type' => 'keyword'],
                            'alt' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer'
                            ],
                            'sort_order' => ['type' => 'integer'],
                            'is_main' => ['type' => 'boolean']
                        ]
                    ],
                    // Основное изображение (для быстрого доступа)
                    'main_image' => [
                        'type' => 'object',
                        'properties' => [
                            'filename' => ['type' => 'keyword'],
                            'path' => ['type' => 'keyword'],
                            'alt' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer'
                            ]
                        ]
                    ],
                    // Файлы товара (документация, сертификаты)
                    'files' => [
                        'type' => 'nested',
                        'properties' => [
                            'id' => ['type' => 'long'],
                            'filename' => ['type' => 'keyword'],
                            'original_name' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer'
                            ],
                            'file_type' => ['type' => 'keyword'],
                            'file_size' => ['type' => 'long'],
                            'description' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer'
                            ],
                            'sort_order' => ['type' => 'integer']
                        ]
                    ],
                    // Аналоги товара
                    'analogs' => [
                        'type' => 'nested',
                        'properties' => [
                            'id' => ['type' => 'long'],
                            'sku' => ['type' => 'keyword'],
                            'name' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer'
                            ],
                            'price' => ['type' => 'double'],
                            'manufacturer' => ['type' => 'keyword'],
                            'quantity' => ['type' => 'integer']
                        ]
                    ],
                    // Аксессуары товара (сгруппированные)
                    'accessories' => [
                        'type' => 'nested',
                        'properties' => [
                            'group_id' => ['type' => 'long'],
                            'group_name' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer'
                            ],
                            'products' => [
                                'type' => 'nested',
                                'properties' => [
                                    'id' => ['type' => 'long'],
                                    'sku' => ['type' => 'keyword'],
                                    'name' => [
                                        'type' => 'text',
                                        'analyzer' => 'russian_analyzer'
                                    ],
                                    'price' => ['type' => 'double'],
                                    'manufacturer' => ['type' => 'keyword']
                                ]
                            ]
                        ]
                    ],
                    // Расширенное описание
                    'full_description' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    'meta_description' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    'meta_keywords' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    // Поля для фильтрации и поиска
                    'price_range' => [
                        'type' => 'keyword'
                    ],
                    'in_stock' => [
                        'type' => 'boolean'
                    ],
                    'available_remote' => [
                        'type' => 'boolean'
                    ],
                    // Поисковые теги (для улучшения поиска)
                    'search_tags' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    // Популярность и рейтинг
                    'popularity_score' => [
                        'type' => 'double'
                    ],
                    'search_boost' => [
                        'type' => 'double'
                    ]
                ]
            ],
            'mappings' => [
                'properties' => [
                    'id' => [
                        'type' => 'long'
                    ],
                    'sku' => [
                        'type' => 'text',
                        'analyzer' => 'sku_analyzer',
                        'fields' => [
                            'keyword' => [
                                'type' => 'keyword'
                            ],
                            'autocomplete' => [
                                'type' => 'text',
                                'analyzer' => 'autocomplete_analyzer',
                                'search_analyzer' => 'search_analyzer'
                            ]
                        ]
                    ],
                    'name' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer',
                        'fields' => [
                            'keyword' => [
                                'type' => 'keyword'
                            ],
                            'autocomplete' => [
                                'type' => 'text',
                                'analyzer' => 'autocomplete_analyzer',
                                'search_analyzer' => 'search_analyzer'
                            ]
                        ]
                    ],
                    'description' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    'price' => [
                        'type' => 'double'
                    ],
                    'quantity' => [
                        'type' => 'integer'
                    ],
                    'is_active' => [
                        'type' => 'boolean'
                    ],
                    'is_featured' => [
                        'type' => 'boolean'
                    ],
                    'manufacturer' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer',
                        'fields' => [
                            'keyword' => [
                                'type' => 'keyword'
                            ]
                        ]
                    ],
                    'categories' => [
                        'type' => 'nested',
                        'properties' => [
                            'id' => [
                                'type' => 'long'
                            ],
                            'name' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer',
                                'fields' => [
                                    'keyword' => [
                                        'type' => 'keyword'
                                    ]
                                ]
                            ],
                            'slug' => [
                                'type' => 'keyword'
                            ]
                        ]
                    ],
                    'attributes' => [
                        'type' => 'nested',
                        'properties' => [
                            'name' => [
                                'type' => 'keyword'
                            ],
                            'value' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer',
                                'fields' => [
                                    'keyword' => [
                                        'type' => 'keyword'
                                    ]
                                ]
                            ]
                        ]
                    ],
                    'views_count' => [
                        'type' => 'integer'
                    ],
                    'sales_count' => [
                        'type' => 'integer'
                    ],
                    'created_at' => [
                        'type' => 'date'
                    ],
                    'updated_at' => [
                        'type' => 'date'
                    ],
                    'suggest' => [
                        'type' => 'completion',
                        'analyzer' => 'russian_analyzer',
                        'preserve_separators' => true,
                        'preserve_position_increments' => true,
                        'max_input_length' => 50
                    ],
                    'slug' => [
                        'type' => 'keyword'
                    ],
                    'sku_org' => [
                        'type' => 'keyword'
                    ],
                    'upc' => [
                        'type' => 'keyword'
                    ],
                    'vat_rate' => [
                        'type' => 'double'
                    ],
                    'quantity_remote' => [
                        'type' => 'integer'
                    ],
                    'quantity_days' => [
                        'type' => 'integer'
                    ],
                    'sort_order' => [
                        'type' => 'integer'
                    ],
                    'status' => [
                        'type' => 'boolean'
                    ],
                    'series' => [
                        'type' => 'object',
                        'properties' => [
                            'id' => ['type' => 'long'],
                            'name' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer',
                                'fields' => [
                                    'keyword' => ['type' => 'keyword']
                                ]
                            ],
                            'slug' => ['type' => 'keyword']
                        ]
                    ],
                    'images' => [
                        'type' => 'nested',
                        'properties' => [
                            'id' => ['type' => 'long'],
                            'filename' => ['type' => 'keyword'],
                            'path' => ['type' => 'keyword'],
                            'alt' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer'
                            ],
                            'sort_order' => ['type' => 'integer'],
                            'is_main' => ['type' => 'boolean']
                        ]
                    ],
                    'main_image' => [
                        'type' => 'object',
                        'properties' => [
                            'filename' => ['type' => 'keyword'],
                            'path' => ['type' => 'keyword'],
                            'alt' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer'
                            ]
                        ]
                    ],
                    'files' => [
                        'type' => 'nested',
                        'properties' => [
                            'id' => ['type' => 'long'],
                            'filename' => ['type' => 'keyword'],
                            'original_name' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer'
                            ],
                            'file_type' => ['type' => 'keyword'],
                            'file_size' => ['type' => 'long'],
                            'description' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer'
                            ],
                            'sort_order' => ['type' => 'integer']
                        ]
                    ],
                    'analogs' => [
                        'type' => 'nested',
                        'properties' => [
                            'id' => ['type' => 'long'],
                            'sku' => ['type' => 'keyword'],
                            'name' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer'
                            ],
                            'manufacturer' => ['type' => 'keyword']
                        ]
                    ],
                    'accessories' => [
                        'type' => 'nested',
                        'properties' => [
                            'id' => ['type' => 'long'],
                            'sku' => ['type' => 'keyword'],
                            'name' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer'
                            ]
                        ]
                    ],
                    'full_description' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    'meta_description' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    'meta_keywords' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    'price_range' => [
                        'type' => 'keyword'
                    ],
                    'in_stock' => [
                        'type' => 'boolean'
                    ],
                    'available_remote' => [
                        'type' => 'boolean'
                    ],
                    'search_tags' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    'popularity_score' => [
                        'type' => 'double'
                    ],
                    'search_boost' => [
                        'type' => 'double'
                    ]
                ]
            ]
        ],

        'categories' => [
            'settings' => [
                'number_of_shards' => 1,
                'number_of_replicas' => 0,
                'max_result_window' => 10000,

                'refresh_interval' => '30s',
                'index.translog.flush_threshold_size' => '1gb',
                'index.translog.sync_interval' => '30s',

                'analysis' => [
                    'analyzer' => [
                        'russian_analyzer' => [
                            'type' => 'custom',
                            'tokenizer' => 'standard',
                            'filter' => [
                                'lowercase',
                                'russian_stop',
                                'asciifolding'
                            ]
                        ],
                        'category_analyzer' => [
                            'type' => 'custom',
                            'tokenizer' => 'standard',
                            'filter' => [
                                'lowercase',
                                'asciifolding'
                            ]
                        ],
                        'autocomplete_analyzer' => [
                            'type' => 'custom',
                            'tokenizer' => 'standard',
                            'filter' => [
                                'lowercase',
                                'autocomplete_filter',
                                'asciifolding'
                            ]
                        ],
                        'search_analyzer' => [
                            'type' => 'custom',
                            'tokenizer' => 'standard',
                            'filter' => [
                                'lowercase',
                                'asciifolding'
                            ]
                        ]
                    ],
                    'filter' => [
                        'russian_stop' => [
                            'type' => 'stop',
                            'stopwords' => '_russian_'
                        ],
                        'autocomplete_filter' => [
                            'type' => 'edge_ngram',
                            'min_gram' => 2,
                            'max_gram' => 20
                        ]
                    ]
                ]
            ],
            'mappings' => [
                'properties' => [
                    'id' => [
                        'type' => 'long'
                    ],
                    'name' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer',
                        'fields' => [
                            'keyword' => [
                                'type' => 'keyword'
                            ],
                            'autocomplete' => [
                                'type' => 'text',
                                'analyzer' => 'autocomplete_analyzer',
                                'search_analyzer' => 'search_analyzer'
                            ]
                        ]
                    ],
                    'slug' => [
                        'type' => 'keyword'
                    ],
                    'description' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    'is_active' => [
                        'type' => 'boolean'
                    ],
                    'is_featured' => [
                        'type' => 'boolean'
                    ],
                    'status' => [
                        'type' => 'boolean'
                    ],
                    'sort_order' => [
                        'type' => 'integer'
                    ],
                    'external_category_id' => [
                        'type' => 'long'
                    ],
                    'created_at' => [
                        'type' => 'date'
                    ],
                    'updated_at' => [
                        'type' => 'date'
                    ],
                    'parent_id' => [
                        'type' => 'long'
                    ],
                    'level' => [
                        'type' => 'integer'
                    ],
                    'path' => [
                        'type' => 'long'
                    ],
                    'full_path' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    'image' => [
                        'type' => 'keyword'
                    ],
                    'main_image' => [
                        'type' => 'keyword'
                    ],
                    'meta_title' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    'meta_description' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    'meta_keywords' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    'products_count' => [
                        'type' => 'integer'
                    ],
                    'search_tags' => [
                        'type' => 'text',
                        'analyzer' => 'russian_analyzer'
                    ],
                    'parent' => [
                        'type' => 'object',
                        'properties' => [
                            'id' => ['type' => 'long'],
                            'name' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer',
                                'fields' => [
                                    'keyword' => ['type' => 'keyword']
                                ]
                            ],
                            'slug' => ['type' => 'keyword']
                        ]
                    ],
                    'children' => [
                        'type' => 'nested',
                        'properties' => [
                            'id' => ['type' => 'long'],
                            'name' => [
                                'type' => 'text',
                                'analyzer' => 'russian_analyzer',
                                'fields' => [
                                    'keyword' => ['type' => 'keyword']
                                ]
                            ],
                            'slug' => ['type' => 'keyword'],
                            'is_active' => ['type' => 'boolean']
                        ]
                    ],
                    'attribute_matrix' => [
                        'type' => 'object',
                        'enabled' => false
                    ],
                    'has_attribute_matrix' => [
                        'type' => 'boolean'
                    ],
                    'suggest' => [
                        'type' => 'completion',
                        'analyzer' => 'russian_analyzer',
                        'preserve_separators' => true,
                        'preserve_position_increments' => true,
                        'max_input_length' => 50
                    ]
                ]
            ]
        ]
    ]
];

