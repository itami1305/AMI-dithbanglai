<?php

use App\Models\AdminUser;
use App\Models\AppAccount;

return [
    'defaults' => ['guard' => 'admin', 'passwords' => 'admins'],
    'guards' => [
        'admin' => ['driver' => 'session', 'provider' => 'admins'],
        // Trang quản trị web của giáo viên, dùng chung tài khoản với app.
        'teacher' => ['driver' => 'session', 'provider' => 'app_accounts'],
    ],
    'providers' => [
        'admins' => ['driver' => 'eloquent', 'model' => AdminUser::class],
        'app_accounts' => ['driver' => 'eloquent', 'model' => AppAccount::class],
    ],
    'passwords' => [
        'admins' => ['provider' => 'admins', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 60],
    ],
    'password_timeout' => 10800,
];
