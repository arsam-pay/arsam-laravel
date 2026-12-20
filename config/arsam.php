<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Arsam API Key
    |--------------------------------------------------------------------------
    |
    | Your business M2M API key from the Arsam developer portal.
    | For multi-business integrations, use Arsam::withApiKey($businessKey).
    |
    */
    'api_key' => env('ARSAM_API_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Base URL & API Version
    |--------------------------------------------------------------------------
    */
    'base_url' => env('ARSAM_BASE_URL', 'https://api.arsam.tech'),
    'version' => env('ARSAM_API_VERSION', 'v1'),

    /*
    |--------------------------------------------------------------------------
    | HTTP Timeouts (Seconds)
    |--------------------------------------------------------------------------
    */
    'timeout' => (int) env('ARSAM_TIMEOUT', 15),
    'connect_timeout' => (int) env('ARSAM_CONNECT_TIMEOUT', 5),

    /*
    |--------------------------------------------------------------------------
    | Safe Retry Configuration
    |--------------------------------------------------------------------------
    |
    | Retries are automatically enabled ONLY for GET requests and POST
    | requests that include an Idempotency-Key header, preventing duplicate
    | inquiry billing on transient network failures.
    |
    */
    'retry' => [
        'times' => (int) env('ARSAM_RETRY_TIMES', 2),
        'sleep_ms' => (int) env('ARSAM_RETRY_SLEEP_MS', 300),
    ],
];
