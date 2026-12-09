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
(CRUD được thực hiện qua trang quản trị, không công khai qua API). Trang khóa học và lịch thi đọc trực tiếp database; một số trang khác vẫn đọc `config/` và bộ câu hỏi từ file. Admin quản lý dữ liệu API, không thay thế toàn bộ nội dung tĩnh của web.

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

## Quản trị nội dung

Mở `/admin/login`. Để tạo tài khoản quản trị đầu tiên tự động khi khởi động/seed, đặt `ADMIN_SEED_EMAIL` và `ADMIN_SEED_PASSWORD` trong `.env` trước khi chạy `docker compose up -d --build`. Nếu thiếu một trong hai giá trị, seeder sẽ bỏ qua; chạy lại seeder không thay đổi tài khoản hoặc mật khẩu đã có. Sau lần tạo đầu tiên, có thể xóa hai biến khỏi `.env` và đổi mật khẩu trong trang quản trị.

Nếu muốn tạo tài khoản thủ công, dùng lệnh tương tác:

```powershell
docker compose exec web php artisan admin:create admin@example.com "Quản trị viên"
```

Lệnh hỏi mật khẩu trong terminal; không đặt mật khẩu trong dòng lệnh hoặc `.env`. Trong admin có thể thêm/vô hiệu hóa nhiều tài khoản, quản lý dữ liệu site, hạng bằng, khóa học, gói học, bộ đề, chương, lịch thi, chỉnh sửa câu hỏi và xem đăng ký tư vấn. Không xóa hầu hết dữ liệu có liên kết; thay vào đó vô hiệu hóa bản ghi khi có cờ tương ứng. Sao lưu database trước khi chỉnh sửa hàng loạt.

Dữ liệu quản trị cập nhật API `/v1/*`; trang khóa học/lịch thi và các thông tin site hiển thị trên web công khai cũng đọc database. Các trang câu điểm liệt và thi thử đọc câu hỏi từ database khi đã nạp dữ liệu; nguồn file chỉ dùng để nạp ban đầu hoặc trong môi trường chưa tạo bảng. Hạng thi, cấu trúc đề, thời gian và điểm đạt của trang thi thử đọc từ Admin → Hạng bằng; `config/quiz.php` chỉ dùng khi chưa tạo bảng và cho giới hạn chống cào.

## Đưa lên VPS

1. Cài Docker trên VPS, trỏ tên miền về IP của VPS, mở cổng 80 và 443.
2. Chép ứng dụng từ thư mục gốc repository lên VPS (bao gồm `compose.yaml`, `Dockerfile`, `app/`, `public/`, `resources/` và các thư mục Laravel; không chép `demo.html`, `assets/`, file PDF).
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
| Hotline, email, địa chỉ, mô tả SEO chung | Admin → Thông tin website (giá trị khởi tạo: `config/site.php`) |
| Khóa học, giá, gói học | Admin → Khóa học / Gói học (giá trị khởi tạo: `config/courses.php`) |
| Lịch thi | Admin → Lịch thi (giá trị khởi tạo: `config/schedule.php`) |
| Hạng thi, cấu trúc đề và điểm đạt | Admin → Hạng bằng (khởi tạo từ `config/quiz.php`) |
| Giới hạn chống cào | `config/quiz.php` |
| Câu hỏi và giải thích điểm liệt | Admin → Câu hỏi (dữ liệu ban đầu: `resources/quiz/`) |
| Hình câu hỏi | `resources/quiz/image/` |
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
