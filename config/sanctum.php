<?php

// App di động dùng token cá nhân (Bearer), không dùng phiên cookie.
return [
    'stateful' => [],
    'guard' => [],
    'expiration' => (int) env('APP_TOKEN_MINUTES', 60 * 24 * 60),
    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),
    'routes' => false,
];
