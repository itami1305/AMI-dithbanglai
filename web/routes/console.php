<?php

use App\Models\Lead;
use Illuminate\Support\Facades\Artisan;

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
