<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Queue Connection Name
    |--------------------------------------------------------------------------
    |
    | Laravel's queue supports a variety of backends via a single, unified
    | API, giving you convenient access to each backend using identical
    | syntax for each. The default queue connection is defined below.
    |
    */

    'default' => env('QUEUE_CONNECTION', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Queue Connections
    |--------------------------------------------------------------------------
    |
    | Here you may configure the connection options for every queue backend
    | used by your application. An example configuration is provided for
    | each backend supported by Laravel. You're also free to add more.
    |
    | Drivers: "sync", "database", "beanstalkd", "sqs", "redis", "null"
    |
    */

    'connections' => [

        'sync' => [
            'driver' => 'sync',
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_QUEUE_CONNECTION'),
            'table' => env('DB_QUEUE_TABLE', 'jobs'),
            'queue' => env('DB_QUEUE', 'default'),
            'retry_after' => (int) env('DB_QUEUE_RETRY_AFTER', 90),
            'after_commit' => false,
        ],

        'beanstalkd' => [
            'driver' => 'beanstalkd',
            'host' => env('BEANSTALKD_QUEUE_HOST', 'localhost'),
            'queue' => env('BEANSTALKD_QUEUE', 'default'),
            'retry_after' => (int) env('BEANSTALKD_QUEUE_RETRY_AFTER', 90),
            'block_for' => 0,
            'after_commit' => false,
        ],

        'sqs' => [
            'driver' => 'sqs',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'prefix' => env('SQS_PREFIX', 'https://sqs.us-east-1.amazonaws.com/your-account-id'),
            'queue' => env('SQS_QUEUE', 'default'),
            'suffix' => env('SQS_SUFFIX'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'after_commit' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
            'queue' => env('REDIS_QUEUE', 'default'),
            'retry_after' => (int) env('REDIS_QUEUE_RETRY_AFTER', 90),
            'block_for' => null,
            'after_commit' => false,
        ],

        'rabbitmq' => [
            'driver' => 'rabbitmq',
            'host' => env('RABBITMQ_HOST', '127.0.0.1'),
            'port' => env('RABBITMQ_PORT', 5672),
            'user' => env('RABBITMQ_USER', 'guest'),
            'password' => env('RABBITMQ_PASSWORD', 'guest'),
            'vhost' => env('RABBITMQ_VHOST', '/'),
            'exchange' => env('RABBITMQ_EXCHANGE_NAME', 'amq.direct'),
            'exchange_type' => env('RABBITMQ_EXCHANGE_TYPE', 'direct'),
            'exchange_routing_key' => env('RABBITMQ_EXCHANGE_ROUTING_KEY', ''),
            'exchange_declare' => env('RABBITMQ_EXCHANGE_DECLARE', true),
            'exchange_durable' => env('RABBITMQ_EXCHANGE_DURABLE', true),
            'exchange_passive' => env('RABBITMQ_EXCHANGE_PASSIVE', false),
            'exchange_auto_delete' => env('RABBITMQ_EXCHANGE_AUTO_DELETE', false),
            'exchange_internal' => env('RABBITMQ_EXCHANGE_INTERNAL', false),
            'exchange_nowait' => env('RABBITMQ_EXCHANGE_NOWAIT', false),
            'exchange_properties' => [],

            'queue' => env('RABBITMQ_QUEUE', 'default'),
            'queue_declare' => env('RABBITMQ_QUEUE_DECLARE', true),
            'queue_declare_bind' => env('RABBITMQ_QUEUE_DECLARE_BIND', true),
            'queue_params' => [
                'passive' => env('RABBITMQ_QUEUE_PASSIVE', false),
                'durable' => env('RABBITMQ_QUEUE_DURABLE', true),
                'exclusive' => env('RABBITMQ_QUEUE_EXCLUSIVE', false),
                'auto_delete' => env('RABBITMQ_QUEUE_AUTO_DELETE', false),
                'arguments' => env('RABBITMQ_QUEUE_ARGUMENTS'),
            ],

            'consumer_params' => [
                'consumer_tag' => env('RABBITMQ_CONSUMER_TAG', ''),
                'no_local' => env('RABBITMQ_CONSUMER_NO_LOCAL', false),
                'no_ack' => env('RABBITMQ_CONSUMER_NO_ACK', false),
                'exclusive' => env('RABBITMQ_CONSUMER_EXCLUSIVE', false),
                'nowait' => env('RABBITMQ_CONSUMER_NOWAIT', false),
                'ticket' => env('RABBITMQ_CONSUMER_TICKET'),
                'arguments' => env('RABBITMQ_CONSUMER_ARGUMENTS'),
            ],

            'qos' => [
                'prefetch_size' => env('RABBITMQ_QOS_PREFETCH_SIZE', 0),
                'prefetch_count' => env('RABBITMQ_PREFETCH_COUNT', 1),
                'global' => env('RABBITMQ_QOS_GLOBAL', false),
            ],

            'heartbeat' => env('RABBITMQ_CONSUMER_HEARTBEAT', 0),
            'channel_rpc_timeout' => env('RABBITMQ_CONSUMER_TIMEOUT', 0.0),
            'ssl_cafile' => env('RABBITMQ_SSL_CAFILE'),
            'ssl_localcert' => env('RABBITMQ_SSL_LOCALCERT'),
            'ssl_localkey' => env('RABBITMQ_SSL_LOCALKEY'),
            'ssl_verify_peer' => env('RABBITMQ_SSL_VERIFY_PEER', true),
            'ssl_passphrase' => env('RABBITMQ_SSL_PASSPHRASE'),
            'read_write_timeout' => env('RABBITMQ_READ_WRITE_TIMEOUT', 3),
            'keepalive' => env('RABBITMQ_KEEPALIVE', false),
            'connection_timeout' => env('RABBITMQ_CONSUMER_CONNECTION_TIMEOUT', 3),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Job Batching
    |--------------------------------------------------------------------------
    |
    | The following options configure the database and table that store job
    | batching information. These options can be updated to any database
    | connection and table which has been defined by your application.
    |
    */

    'batching' => [
        'database' => env('DB_CONNECTION', 'sqlite'),
        'table' => 'job_batches',
    ],

    /*
    |--------------------------------------------------------------------------
    | Failed Queue Jobs
    |--------------------------------------------------------------------------
    |
    | These options configure the behavior of failed queue job logging so you
    | can control how and where failed jobs are stored. Laravel ships with
    | support for storing failed jobs in a simple file or in a database.
    |
    | Supported drivers: "database-uuids", "dynamodb", "file", "null"
    |
    */

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'sqlite'),
        'table' => 'failed_jobs',
    ],

];
