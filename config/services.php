<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'ssms_su' => [
        'api_url' => env('SSMS_SU_API_URL', 'https://api2.ssms.su'),
        'email' => env('SSMS_SU_EMAIL', ''),
        'password' => env('SSMS_SU_PASSWORD', ''),
        'sender' => env('SSMS_SU_SENDER', 'SMS'),
        'code_length' => 4,
        'message_template' => 'Ваш код для входа: {code}. Никому не сообщайте этот код.',
        'phone_limit_per_hour' => 20,
        'session_limit_per_hour' => 20,
    ],

    'elasticsearch' => [
        'host' => env('ELASTICSEARCH_HOST', 'elasticsearch'),
        'port' => env('ELASTICSEARCH_PORT', 9200),
        'scheme' => env('ELASTICSEARCH_SCHEME', 'http'),
        'user' => env('ELASTICSEARCH_USER', 'elastic'),
        'pass' => env('ELASTICSEARCH_PASS', ''),
        'index_prefix' => env('ELASTICSEARCH_INDEX_PREFIX', 'industriation_'),
        'timeout' => env('ELASTICSEARCH_TIMEOUT', 30),
    ],

];
