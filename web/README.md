# Web AMI Đi Thi Bằng Lái

Laravel 13 (Blade) + Tailwind 3 + Vite, chạy bằng Docker (FrankenPHP).

## Chạy thử trên máy

Cần Docker Desktop. File `.env` trên máy này đã cấu hình cổng 8090.

```powershell
docker compose up -d --build
```

Mở http://localhost:8090. Sửa code xong thì chạy lại lệnh trên.

Chạy test:

```powershell
docker build --target test .
```

## API dữ liệu (/v1)

Đặc tả: `docs/api-endpoints.md`. Dữ liệu nằm trong MySQL, chỉ có đọc, bốc đề và nhận đăng ký
(không có CRUD). **Các trang web hiện vẫn đọc file và `config/`, chưa gọi API.**

1. Điền `DB_USERNAME`, `DB_PASSWORD` trong `.env`. Nếu muốn tạo tài khoản riêng, chạy trên MySQL:

   ```sql
   CREATE DATABASE ami_bang_lai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'ami'@'%' IDENTIFIED BY '<đặt mật khẩu>';
   GRANT ALL PRIVILEGES ON ami_bang_lai.* TO 'ami'@'%';
   ```

2. `docker compose up -d --build`. Lúc khởi động tự tạo bảng và nạp giá trị mặc định.
3. Gọi thử (thay khóa bằng `API_KEY` trong `.env`):

   ```powershell
   curl.exe -H "Authorization: Bearer <API_KEY>" http://localhost:8090/v1/courses
   ```

Khởi động lỗi thì xem `docker compose logs web`.

Seed chỉ nạp nhóm dữ liệu còn trống, nên giá hay nội dung sửa trực tiếp trong database không
bị ghi đè. Muốn nạp lại một nhóm thì xóa dữ liệu bảng đó rồi chạy
`docker compose exec web php artisan db:seed --force`. Không dùng `migrate:fresh` trên máy
thật vì xóa cả danh sách khách đăng ký.

## Đưa lên VPS

1. Cài Docker trên VPS, trỏ tên miền về IP của VPS, mở cổng 80 và 443.
2. Chép **chỉ thư mục `web/`** lên VPS (không chép `demo.html`, `assets/`, file PDF).
3. Tạo `.env` mới từ `.env.example` (không dùng lại `.env` của máy chạy thử).
4. Tạo khóa và dán vào `APP_KEY` trong `.env`:
   `docker compose run --rm --no-deps web php artisan key:generate --show`
5. Điền `APP_URL`, `SERVER_NAME`, `GA_MEASUREMENT_ID`, `GOOGLE_SITE_VERIFICATION`.
6. `docker compose up -d --build` — chứng chỉ HTTPS được cấp tự động.
7. Khai báo `https://<tên miền>/sitemap.xml` trong Google Search Console.

Đổi `.env` xong cần chạy `docker compose up -d` để áp dụng.

## Sửa nội dung ở đâu

| Nội dung | File |
|---|---|
| Hotline, email, địa chỉ, mô tả SEO chung | `config/site.php` |
| Khóa học, giá, gói học | `config/courses.php` |
| Lịch thi | `config/schedule.php` |
| Cấu trúc đề thi, giới hạn chống cào | `config/quiz.php` |
| Câu hỏi và hình | `resources/quiz/` |
| Giải thích 60 câu điểm liệt | `resources/quiz/critical-explanations.json` |
| Giao diện từng trang | `resources/views/pages/` |
| Header, footer, thẻ meta, Google Analytics | `resources/views/partials/` |
| JavaScript phần thi | `resources/js/exam/` |

## Khách đăng ký tư vấn

Lưu vào bảng `leads` của database khai trong `.env` (MySQL, hoặc SQLite trong volume `app-data`), nhớ sao lưu. Xuất ra Excel:

```powershell
docker compose exec -T web php artisan leads:export > leads.csv
```

Muốn gửi thêm tới Google Sheet, email hoặc CRM: nối tại `app/Http/Controllers/LeadController.php`.

## 60 trang câu điểm liệt

Trang `/cau-diem-liet` và 60 trang con được công khai cho Google. Phần giải thích điều khiển bằng
`CRITICAL_EXPLANATIONS` trong `.env`: `hidden` (mặc định, chỉ hiện câu hỏi và đáp án), `draft`
(hiện kèm nhãn nháp, các trang này không được lập chỉ mục), `approved` (đã duyệt, hiện chính thức).

## Bảo vệ bộ đề

Ngoại trừ 60 câu điểm liệt ở trên:

- Câu hỏi và hình nằm trong `resources/`, không có đường dẫn tải trực tiếp.
- Trình duyệt chỉ nhận từng câu; đáp án và mẹo chỉ trả về sau khi chọn hoặc nộp bài.
- API cần phiên làm bài và mã CSRF, bị giới hạn tần suất, không cho lập chỉ mục.
- Giới hạn: câu đang hiển thị thì người dùng vẫn xem và chép được; người kiên trì vẫn
  gom dần được bộ đề. Muốn chặt hơn cần bắt đăng nhập.

Nếu đặt web sau Nginx hoặc Cloudflare, khai báo `TRUSTED_PROXIES`, nếu không mọi khách
sẽ bị tính chung một IP.
