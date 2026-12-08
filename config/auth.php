<?php

use App\Models\AdminUser;

return [
    'defaults' => ['guard' => 'admin', 'passwords' => 'admins'],
    'guards' => [
        'admin' => ['driver' => 'session', 'provider' => 'admins'],
    ],
    'providers' => [
        'admins' => ['driver' => 'eloquent', 'model' => AdminUser::class],
    ],
    'passwords' => [
        'admins' => ['provider' => 'admins', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 60],
    ],
    'password_timeout' => 10800,
];
