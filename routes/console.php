<?php

use App\Models\AdminUser;
use App\Models\Lead;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;

// Cần cron/Task Scheduler chạy: php artisan schedule:run mỗi phút.
Schedule::command('app:send-reminders')->everyFifteenMinutes()->withoutOverlapping();

Artisan::command('admin:create {email} {name}', function (string $email, string $name) {
    if (AdminUser::where('email', $email)->exists()) {
        $this->error('Email này đã có tài khoản quản trị.');

        return;
    }
    $password = $this->secret('Mật khẩu (ít nhất 12 ký tự)');
    if (strlen((string) $password) < 12) {
        $this->error('Mật khẩu phải có ít nhất 12 ký tự.');

        return;
    }
    AdminUser::create(['email' => $email, 'name' => $name, 'password' => Hash::make($password), 'is_active' => true]);
    $this->info('Đã tạo tài khoản quản trị.');
})->purpose('Tạo tài khoản admin đầu tiên, nhập mật khẩu kín qua terminal');

// php artisan leads:export > leads.csv
Artisan::command('leads:export', function () {
    $columns = ['created_at', 'name', 'phone', 'interest', 'course', 'package', 'note', 'source'];
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // để Excel đọc đúng tiếng Việt
    fputcsv($out, $columns, escape: '');

    foreach (Lead::orderBy('id')->cursor() as $lead) {
        // Chặn công thức độc hại khi mở bằng Excel.
        fputcsv($out, array_map(function (string $column) use ($lead) {
            $value = (string) $lead->{$column};

            return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
        }, $columns), escape: '');
    }
})->purpose('Xuất danh sách đăng ký tư vấn ra CSV');
