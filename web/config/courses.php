<?php

// Khóa học và gói học. Giá đang là giá minh họa như bản demo.
return [
    'items' => [
        'hang-a1' => [
            'code' => 'A1', 'name' => 'Khóa học Hạng A1', 'title' => 'Bằng Lái Hạng A1', 'kicker' => 'Xe máy 2 bánh',
            'price' => 750000, 'featured' => false, 'button' => 'Đăng Ký Hạng A1',
            'description' => 'Khóa học Hạng A1',
            'seo' => 'Học và thi bằng lái xe máy hạng A1 tại AMI: so sánh 3 gói học, quyền lợi và học phí.',
            'features' => [
                'Thi mỗi tuần, có bằng sau 7-10 ngày',
                'Miễn phí tài liệu 250 câu hỏi & mẹo đậu',
                'Tập xe cảm ứng vòng số 8 miễn phí',
                'Hỗ trợ chụp ảnh, khám sức khỏe tại chỗ',
            ],
        ],
        'hang-b' => [
            'code' => 'B', 'name' => 'Khóa học Hạng B', 'title' => 'Bằng Lái Hạng B', 'kicker' => 'Ô tô số tự động & số sàn',
            'price' => 16900000, 'featured' => true, 'button' => 'Đăng Ký Ngay',
            'description' => '(Ô tô chở người đến 8 chỗ, không kể người lái; ô tô tải và chuyên dùng đến 3.500 kg; kéo rơ moóc đến 750 kg)',
            'seo' => 'Học lái xe ô tô hạng B số tự động và số sàn tại AMI: 1 thầy 1 trò, so sánh 3 gói học và học phí.',
            'features' => [
                'Học thực hành <strong>1 thầy / 1 trò / 1 xe</strong>',
                'Đã bao gồm chạy DAT đường trường 710km - 810km',
                'Luyện cabin mô phỏng & 11 bài sa hình chuẩn',
                'Đưa đón học viên tại điểm hẹn gần nhà',
                'Cam kết không phát sinh chi phí phụ',
            ],
        ],
        'hang-c1-c' => [
            'code' => 'C1 / C', 'name' => 'Khóa học Hạng C1 / C', 'title' => 'Bằng Lái Hạng C1 / C', 'kicker' => 'Xe tải chuyên nghiệp',
            'price' => 19500000, 'featured' => false, 'button' => 'Đăng Ký Hạng C1/C',
            'description' => 'Khóa học Hạng C1 / C',
            'seo' => 'Học bằng lái xe tải hạng C1, C tại AMI: thực hành trên xe đời mới, so sánh 3 gói học và học phí.',
            'features' => [
                'Điều khiển ô tô tải trên 3.500 kg và xe hạng B',
                'Thực hành trực tiếp trên xe tải đời mới',
                'Bao gồm lệ phí chạy DAT & thi tốt nghiệp',
                'Hỗ trợ chia làm 3 đợt thanh toán',
            ],
        ],
    ],

    'packages' => [
        [
            'name' => 'Phổ thông', 'multiplier' => 1.0,
            'description' => 'Tự tin học cùng nền tảng. Phù hợp người đã có kinh nghiệm hoặc tự học.',
            'label' => 'QUYỀN LỢI',
            'benefits' => [
                'Tư vấn chọn hạng và trường, hướng dẫn hồ sơ và VNeID',
                'Cam kết học lại theo điều kiện hợp đồng',
                'Học trên website AMI, ngân hàng câu hỏi trên web',
                'Luyện sa hình',
                'Ôn lý thuyết chung và hướng dẫn giấy tờ',
                'Theo dõi tiến độ, hỗ trợ Zalo và hotline 7 ngày',
                'Lịch học linh hoạt, ưu đãi nhóm từ 2 người',
                'Theo dõi hồ sơ và nhận bằng',
            ],
        ],
        [
            'name' => 'Đồng hành', 'multiplier' => 1.15,
            'description' => 'Có người kèm sát đường trường. Phù hợp người mới học lần đầu.',
            'label' => 'TẤT CẢ QUYỀN LỢI PHỔ THÔNG, CỘNG THÊM:',
            'benefits' => [
                'Ứng dụng học riêng và tài khoản học do AMI cấp',
                'Luyện đủ 12 bài đường trường (tối thiểu 5 km)',
                'Ôn 1-1 trước ngày thi',
                'Hỗ trợ đăng ký khám sức khoẻ',
            ],
        ],
        [
            'name' => 'An tâm', 'multiplier' => 1.3,
            'description' => 'Đồng hành trọn vẹn, từ hồ sơ đến ngày nhận bằng. Phù hợp người bận rộn và phụ huynh.',
            'label' => 'TẤT CẢ QUYỀN LỢI ĐỒNG HÀNH, CỘNG THÊM:',
            'benefits' => [
                'Tự do đón đi học và đi thi',
                'Đi cùng học viên trong ngày thi',
                'Voucher sim và biển số đẹp sau khi đậu',
            ],
            'extra_label' => 'ĐẶC QUYỀN RIÊNG AN TÂM',
            'extra_benefits' => ['Báo cáo định kỳ cho phụ huynh'],
        ],
    ],
];
