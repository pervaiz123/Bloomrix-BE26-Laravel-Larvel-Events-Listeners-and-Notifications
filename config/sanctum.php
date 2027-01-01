<?php

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;

return [
    /*
    |--------------------------------------------------------------------------
    | Stateful Domains
    |--------------------------------------------------------------------------
    |
    | This project uses Sanctum personal access tokens for its assignment APIs.
    | The list is retained for the optional first-party SPA configuration.
    |
    */
    'stateful' => explode(',', env(
        'SANCTUM_STATEFUL_DOMAINS',
        'localhost,localhost:8024,127.0.0.1,127.0.0.1:8024,::1'
    )),

    // The BE26 application retains BE25 bearer token authentication; the existing web UI keeps session auth.
    'guard' => [],

    // Tokens created by the API login expire after 12 hours.
    'expiration' => (int) env('SANCTUM_EXPIRATION', 720),

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),

    'middleware' => [
        'authenticate_session' => AuthenticateSession::class,
        'encrypt_cookies' => EncryptCookies::class,
        'validate_csrf_token' => ValidateCsrfToken::class,
    ],
];
