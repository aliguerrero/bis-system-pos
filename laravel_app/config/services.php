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
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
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

    'tasas_cambio' => [
        'bcv_url' => env('EXCHANGE_BCV_URL', 'https://www.bcv.org.ve/tasas-informativas-sistema-bancario'),
        'bcv_url_fallbacks' => env('EXCHANGE_BCV_URL_FALLBACKS', 'https://www.bcv.org.ve/'),
        'bcv_timeout' => (int) env('EXCHANGE_BCV_TIMEOUT', 15),
        'bcv_retry_attempts' => (int) env('EXCHANGE_BCV_RETRY_ATTEMPTS', 2),
        'bcv_retry_sleep_ms' => (int) env('EXCHANGE_BCV_RETRY_SLEEP_MS', 700),
        'bcv_alt_api_enabled' => filter_var(env('EXCHANGE_BCV_ALT_API_ENABLED', true), FILTER_VALIDATE_BOOL),
        'bcv_alt_api_url' => env('EXCHANGE_BCV_ALT_API_URL', 'https://bcv-api.rafnixg.dev/rates/'),
        'bcv_alt_api_timeout' => (int) env('EXCHANGE_BCV_ALT_API_TIMEOUT', 12),
        'bcv_alt_api_json_path' => env('EXCHANGE_BCV_ALT_API_JSON_PATH', 'dollar'),
        'http_verify' => filter_var(env('EXCHANGE_HTTP_VERIFY', true), FILTER_VALIDATE_BOOL),
        'retry_without_ssl_verify' => filter_var(env('EXCHANGE_RETRY_WITHOUT_SSL_VERIFY', true), FILTER_VALIDATE_BOOL),
        'ca_bundle' => env('EXCHANGE_CA_BUNDLE', ''),
        'binance_p2p_url' => env('EXCHANGE_BINANCE_P2P_URL', 'https://p2p.binance.com/bapi/c2c/v2/friendly/c2c/adv/search'),
        'binance_timeout' => (int) env('EXCHANGE_BINANCE_TIMEOUT', 15),
        'binance_trade_type' => env('EXCHANGE_BINANCE_TRADE_TYPE', 'SELL'),
        'binance_rows' => (int) env('EXCHANGE_BINANCE_ROWS', 20),
        'binance_top' => (int) env('EXCHANGE_BINANCE_TOP', 5),
        'binance_pay_types' => env('EXCHANGE_BINANCE_PAY_TYPES', ''),
    ],

    'tienda_online_routing' => [
        'base_url' => env('TIENDA_ONLINE_ROUTING_BASE_URL', 'https://router.project-osrm.org'),
        'base_urls' => array_values(array_filter(array_map(
            static fn ($value): string => trim((string) $value),
            explode(',', (string) env(
                'TIENDA_ONLINE_ROUTING_BASE_URLS',
                'https://router.project-osrm.org,https://routing.openstreetmap.de/routed-bike,https://routing.openstreetmap.de/routed-car'
            ))
        ))),
        'profile' => env('TIENDA_ONLINE_ROUTING_PROFILE', 'driving'),
        'timeout' => (int) env('TIENDA_ONLINE_ROUTING_TIMEOUT', 3),
        'retry_attempts' => (int) env('TIENDA_ONLINE_ROUTING_RETRY_ATTEMPTS', 0),
        'retry_sleep_ms' => (int) env('TIENDA_ONLINE_ROUTING_RETRY_SLEEP_MS', 250),
        'require_exact' => filter_var(env('TIENDA_ONLINE_ROUTING_REQUIRE_EXACT', true), FILTER_VALIDATE_BOOL),
    ],

];
