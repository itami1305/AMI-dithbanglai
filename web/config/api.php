<?php

// API dữ liệu (/v1/*), chỉ cho máy chủ gọi bằng khóa Bearer.
return [
    'key' => env('API_KEY'),
    'requests_per_minute' => (int) env('API_REQUESTS_PER_MINUTE', 600),
];
