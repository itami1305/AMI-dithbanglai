<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('admin.seed.email');
        $password = config('admin.seed.password');

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ! is_string($password) || $password === '') {
            return;
        }

        AdminUser::firstOrCreate(['email' => $email], [
            'name' => 'Quản trị viên',
            'password' => $password,
            'is_active' => true,
        ]);
    }
}
