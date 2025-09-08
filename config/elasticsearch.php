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
    'timeout' => env('ELASTICSEARCH_TIMEOUT', 30),
    'connect_timeout' => env('ELASTICSEARCH_CONNECT_TIMEOUT', 10),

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
                    ]
                ]
            ]
        ]
    ]
];

