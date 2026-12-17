<?php

// Chỉ cần khi chạy app bằng Expo web lúc phát triển; app Android/iOS không bị ràng buộc CORS.
return [
    'paths' => ['v1/app/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_filter(explode(',', (string) env('APP_CORS_ORIGINS', 'http://localhost:8081'))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type'],
    'exposed_headers' => [],
    'max_age' => 600,
    'supports_credentials' => false,
];
