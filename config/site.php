<?php

// Thông tin dùng chung toàn site (header, footer, liên hệ, thẻ meta, Google Analytics).
return [
    'name' => 'AMI Đi Thi Bằng Lái',
    'title' => 'AMI Đi Thi Bằng Lái - Hệ Thống Đào Tạo & Sát Hạch GPLX',
    'description' => 'Đào tạo và ôn thi bằng lái xe cùng AMI: khóa học hạng A1, B, C1/C, thi thử lý thuyết 600 câu, lịch thi sát hạch và mẹo ôn thi sa hình.',

    'hotline' => '0987.666.666',
    'email' => 'hotro@amidithibanglai.vn',
    'website' => 'www.amidithibanglai.vn',
    'address' => 'Số 188 Đường Nguyễn Văn Linh, Quận Hải Châu / Chi nhánh Toàn Quốc',
    'hours' => '07:30 – 21:00 (Tất cả các ngày trong tuần, kể cả T7 & CN)',
    'short_hours' => 'Thứ Hai - Chủ Nhật: 07:30 - 21:00',

    // Thanh thông tin trên cùng, đồng bộ với website thương hiệu sodepami.vn.
    'company' => 'Công ty TNHH MTV ĐẠI LONG - AMI',
    'brand_url' => 'https://sodepami.vn',
    // Ảnh mặc định (đường dẫn trong thư mục public); đổi trong Quản trị > Website.
    'hero_image' => 'assets/banner-hero.jpg',
    'intro_image' => 'images/logo-ami.webp',
    'intro_background' => 'images/hero-1120.webp',
    'header_logo' => 'images/logo-ami.webp',
    'footer_logo' => 'images/logo-ami.webp',
    // Nút Zalo trên thanh điều hướng dưới (mobile).
    'zalo' => 'https://zalo.me/0987666666',

    // Danh sách "Video giới thiệu" trên trang chủ. youtube: link hoặc mã video YouTube;
    // để null thì thẻ hiển thị "Sắp ra mắt". Có thể ghi đè trong Quản trị > Cấu hình (khóa "videos").
    'videos' => [
        ['title' => 'Giới thiệu AMI - Như vậy mới là bạn', 'youtube' => null],
        ['title' => 'Một buổi học thực hành lái xe', 'youtube' => null],
        ['title' => 'Mẹo thi sa hình hạng B', 'youtube' => null],
        ['title' => 'Chia sẻ của học viên sau ngày thi', 'youtube' => null],
    ],

    'ga_id' => env('GA_MEASUREMENT_ID'),
    'google_site_verification' => env('GOOGLE_SITE_VERIFICATION'),
    // Đặt false trên máy chủ chạy thử để Google không lập chỉ mục.
    'indexable' => (bool) env('SEO_INDEXABLE', true),

    'lead_interests' => [
        'Hạng B - Ô tô số tự động (B1 cũ)',
        'Hạng B - Ô tô số sàn (B2 cũ)',
        'Hạng A1 / A - Xe mô tô 2 bánh',
        'Hạng C1 / C - Xe tải',
        'Bổ túc tay lái đường trường',
    ],
];
