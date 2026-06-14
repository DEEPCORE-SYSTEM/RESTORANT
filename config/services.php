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

    'sunat' => [
        'api_url' => env('SUNAT_API_URL', 'https://api.apis.net.pe/v1/'),
        'api_token' => env('SUNAT_API_TOKEN', ''),
        'timeout' => env('SUNAT_API_TIMEOUT', 30),
        'verify_ssl' => env('SUNAT_VERIFY_SSL', false),
        'cache_enabled' => env('SUNAT_CACHE_ENABLED', true),
        'cache_ttl' => env('SUNAT_CACHE_TTL', 86400), // 24 horas
    ],

    'apiperu' => [
        'token' => env('APIPERU_TOKEN', ''),
    ],

];
