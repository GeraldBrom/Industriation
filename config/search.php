<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Search Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration settings for search functionality
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Autocomplete Configuration
    |--------------------------------------------------------------------------
    |
    | Settings for search autocomplete functionality
    |
    */
    'autocomplete' => [
        /*
        |--------------------------------------------------------------------------
        | Minimum Query Length
        |--------------------------------------------------------------------------
        |
        | The minimum number of characters required before autocomplete suggestions
        | are shown to the user.
        |
        */
        'min_length' => env('SEARCH_AUTOCOMPLETE_MIN_LENGTH', 4),

        /*
        |--------------------------------------------------------------------------
        | Maximum Suggestions
        |--------------------------------------------------------------------------
        |
        | The maximum number of suggestions to return in autocomplete responses.
        |
        */
        'max_suggestions' => env('SEARCH_AUTOCOMPLETE_MAX_SUGGESTIONS', 10),

        /*
        |--------------------------------------------------------------------------
        | Popular Queries Count
        |--------------------------------------------------------------------------
        |
        | The number of popular queries to return when showing popular searches.
        |
        */
        'popular_queries_count' => env('SEARCH_POPULAR_QUERIES_COUNT', 8),

        /*
        |--------------------------------------------------------------------------
        | Popular Categories Count
        |--------------------------------------------------------------------------
        |
        | The number of popular categories to return when showing popular categories.
        |
        */
        'popular_categories_count' => env('SEARCH_POPULAR_CATEGORIES_COUNT', 6),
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
        /*
        |--------------------------------------------------------------------------
        | Items Per Page
        |--------------------------------------------------------------------------
        |
        | Default number of search results per page
        |
        */
        'per_page' => env('SEARCH_RESULTS_PER_PAGE', 20),

        /*
        |--------------------------------------------------------------------------
        | Maximum Items Per Page
        |--------------------------------------------------------------------------
        |
        | Maximum number of search results allowed per page
        |
        */
        'max_per_page' => env('SEARCH_RESULTS_MAX_PER_PAGE', 100),
    ],
];
