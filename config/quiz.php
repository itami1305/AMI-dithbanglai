<?php

$motoRatio = ['rules' => 8, 'culture' => 1, 'techStruct' => 1, 'signs' => 8, 'sahinh' => 6];

// Cấu trúc đề theo Thông tư 108/2026/TT-BCA (theo ghi chú của bản demo: áp dụng từ 01/03/2027).
// bank: bộ câu hỏi để bốc đề; dl_key: nhóm câu điểm liệt dùng cho hạng đó.
return [
    'data_path' => resource_path('quiz/questions.json'),
    'image_path' => resource_path('quiz/image'),

    // Giải thích trên trang 60 câu điểm liệt: hidden (ẩn), draft (hiện kèm nhãn nháp), approved (đã duyệt).
    'critical_explanations' => env('CRITICAL_EXPLANATIONS', 'hidden'),

    'classes' => [
        'A1' => ['name' => 'A1, A', 'desc' => 'Xe mô tô hai bánh', 'bank' => 'A1', 'dl_key' => 'diemLietA1', 'total' => 40, 'minutes' => 27, 'pass' => 36, 'ratio' => $motoRatio],
        'B1' => ['name' => 'B1', 'desc' => 'Xe mô tô ba bánh', 'bank' => 'B1', 'dl_key' => 'diemLietB1', 'total' => 50, 'minutes' => 33, 'pass' => 45, 'ratio' => $motoRatio],
        'B' => ['name' => 'B', 'desc' => 'Ô tô đến 8 chỗ, tải ≤ 3.500 kg', 'bank' => 'oto', 'dl_key' => 'diemLiet', 'total' => 50, 'minutes' => 33, 'pass' => 45, 'ratio' => ['rules' => 8, 'culture' => 1, 'tech' => 1, 'struct' => 1, 'signs' => 9, 'sahinh' => 9]],
        'C1' => ['name' => 'C1', 'desc' => 'Ô tô tải 3.500 – 7.500 kg', 'bank' => 'oto', 'dl_key' => 'diemLiet', 'total' => 60, 'minutes' => 40, 'pass' => 54, 'ratio' => ['rules' => 10, 'culture' => 1, 'tech' => 2, 'struct' => 1, 'signs' => 10, 'sahinh' => 10]],
        'C' => ['name' => 'C', 'desc' => 'Ô tô tải trên 7.500 kg', 'bank' => 'oto', 'dl_key' => 'diemLiet', 'total' => 70, 'minutes' => 47, 'pass' => 63, 'ratio' => ['rules' => 10, 'culture' => 1, 'tech' => 2, 'struct' => 1, 'signs' => 14, 'sahinh' => 11]],
        'D' => ['name' => 'D1, D2, D', 'desc' => 'Ô tô chở người', 'bank' => 'oto', 'dl_key' => 'diemLiet', 'total' => 80, 'minutes' => 53, 'pass' => 72, 'ratio' => ['rules' => 10, 'culture' => 1, 'tech' => 2, 'struct' => 1, 'signs' => 16, 'sahinh' => 14]],
        'BE' => ['name' => 'BE, C1E, CE, D1E, D2E, DE', 'desc' => 'Xe kéo rơ moóc', 'bank' => 'oto', 'dl_key' => 'diemLiet', 'total' => 90, 'minutes' => 60, 'pass' => 81, 'ratio' => ['rules' => 10, 'culture' => 1, 'tech' => 2, 'struct' => 1, 'signs' => 16, 'sahinh' => 14]],
    ],

    // Chuyên đề → các chương được bốc câu.
    'topics' => ['rules' => [1], 'culture' => [2], 'tech' => [3], 'struct' => [4], 'techStruct' => [3, 4], 'signs' => [5], 'sahinh' => [6]],

    'chapters' => [
        1 => 'Chương I. Quy định chung và quy tắc giao thông',
        2 => 'Chương II. Văn hóa giao thông, đạo đức, PCCC, cứu hộ',
        3 => 'Chương III. Kỹ thuật lái xe',
        4 => 'Chương IV. Cấu tạo và sửa chữa',
        5 => 'Chương V. Báo hiệu đường bộ',
        6 => 'Chương VI. Sa hình và xử lý tình huống',
    ],

    // Giới hạn chống cào dữ liệu. Giới hạn theo IP để rộng vì nhiều học viên có thể chung một IP.
    'limits' => [
        'start_per_minute' => 12,
        'start_per_day' => 300,
        'requests_per_session_per_minute' => 150,
        'requests_per_ip_per_minute' => 600,
        'requests_per_ip_per_day' => 20000,
    ],
];
