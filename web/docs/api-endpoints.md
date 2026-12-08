# Đặc tả API dữ liệu – AMI Đi Thi Bằng Lái

Mục tiêu: toàn bộ dữ liệu của web lấy từ API, bỏ `resources/quiz/*.json`, `config/courses.php`,
`config/schedule.php` và phần dữ liệu trong `config/quiz.php`, `config/site.php`.

## 1. Nguyên tắc chung

```
Trình duyệt ──► Web Laravel (render HTML) ──► API dữ liệu
```

- Chỉ **máy chủ web** gọi API. Trình duyệt không gọi thẳng, nên khóa API không bị lộ và
  trang vẫn render sẵn HTML cho SEO.
- Base URL: `{API_BASE_URL}/v1`
- Xác thực: `Authorization: Bearer {API_KEY}`
- Định dạng: JSON, UTF-8. Ngày `YYYY-MM-DD`, thời điểm ISO 8601. Tiền là số nguyên VND.
- Tên trường dùng `snake_case`.
- API chỉ trả bản ghi đang bật, đã sắp xếp theo thứ tự hiển thị.

### Phản hồi

```json
{ "data": {}, "meta": {} }
```

Lỗi:

```json
{
  "error": {
    "code": "question_not_found",
    "message": "Không tìm thấy câu hỏi số 999. Số câu hợp lệ từ 1 đến 600.",
    "details": { "number": 999 },
    "request_id": "01JF8Z6Q3M7N2K9V4T5B8C1D0E"
  }
}
```

Thành công trả `200` / `201`. Dữ liệu chưa đổi (`If-None-Match` khớp `ETag`) trả `304`.

**Yêu cầu bắt buộc:** mọi endpoint bọc xử lý trong `try/catch` và trả lỗi cụ thể.

- Bắt riêng từng loại lỗi (kiểm tra tham số, không có bản ghi, cơ sở dữ liệu, dịch vụ ngoài),
  mỗi loại một `code`. `catch` tổng chỉ là lớp cuối, trả `internal_error`.
- `code`: cố định, bằng tiếng Anh, để web xử lý theo mã.
- `message`: tiếng Việt, nói rõ **cái gì sai, giá trị nào, cần làm gì**. Không dùng câu chung
  chung như "Có lỗi xảy ra".
- `details`: dữ liệu liên quan. Lỗi tham số liệt kê từng trường.
- `request_id`: có trong mọi lỗi, trùng với dòng log để tra cứu.
- Không trả stack trace, câu SQL, đường dẫn file hay khóa bí mật. Chi tiết đó chỉ ghi log.
- Không trả `200` kèm lỗi, không trả mảng rỗng để che lỗi.

Lỗi tham số:

```json
{
  "error": {
    "code": "validation_failed",
    "message": "Đăng ký chưa gửi được: số điện thoại chưa đúng định dạng.",
    "details": { "phone": ["Số điện thoại chưa đúng định dạng."] },
    "request_id": "01JF8Z6Q3M7N2K9V4T5B8C1D0F"
  }
}
```

### Bảng mã lỗi

| HTTP | `code` | Endpoint | `message` mẫu |
|---|---|---|---|
| 401 | `invalid_api_key` | tất cả | Khóa API thiếu hoặc không đúng. |
| 404 | `route_not_found` | tất cả | Không có endpoint `{method} {path}`. |
| 404 | `course_not_found` | 4 | Không tìm thấy khóa học "{slug}". |
| 404 | `question_set_not_found` | 6, 7 | Không có bộ đề "{code}". |
| 404 | `page_out_of_range` | 6 | Trang {page} không tồn tại, bộ này có {total_pages} trang. |
| 404 | `question_not_found` | 7, 8 | Không tìm thấy câu hỏi số {number}. Số câu hợp lệ từ 1 đến 600. |
| 404 | `question_not_in_set` | 7 | Câu {number} không thuộc bộ đề {code} hoặc bộ lọc đang chọn. |
| 404 | `license_class_not_found` | 10 | Không có hạng bằng "{license_class}". |
| 409 | `idempotency_conflict` | 12 | `Idempotency-Key` này đã dùng cho một đăng ký có nội dung khác. |
| 422 | `validation_failed` | tất cả | Nêu trường sai và lý do. |
| 422 | `too_many_numbers` | 8 | Chỉ lấy tối đa 100 câu một lần, yêu cầu đang có {count}. |
| 422 | `exam_pool_insufficient` | 10 | Chương {chapter} của hạng {license_class} cần {need} câu nhưng chỉ có {have}. |
| 429 | `rate_limited` | tất cả | Gọi quá nhiều, thử lại sau {seconds} giây. Kèm header `Retry-After`. |
| 500 | `internal_error` | tất cả | Máy chủ dữ liệu gặp lỗi khi xử lý {việc đang làm}. Mã tra cứu: {request_id}. |
| 503 | `database_unavailable` | tất cả | Không kết nối được cơ sở dữ liệu, thử lại sau. |
| 500 | `database_error` | tất cả | Truy vấn cơ sở dữ liệu lỗi khi {việc đang làm}. |
| 500 | `data_not_seeded` | 1 | Chưa có thông tin chung trong database. |
| 503 | `api_key_not_configured` | tất cả | Máy chủ chưa cấu hình `API_KEY`. |
| 405 | `method_not_allowed` | tất cả | Endpoint không nhận phương thức này. |
| 404 | `image_not_found` | 13 | Câu {number} không có hình. |

### Phân trang

Tham số `page` (mặc định 1), `per_page` (mặc định **50**, tối đa **50**).

```json
"meta": { "page": 1, "per_page": 50, "total": 600, "total_pages": 12 }
```

`page` vượt quá `total_pages` trả `404`.

## 2. Danh sách endpoint

| # | Method | Endpoint | Dùng cho |
|---|---|---|---|
| 1 | GET | `/site` | Header, footer, liên hệ, form tư vấn, số liệu trang chủ |
| 2 | GET | `/license-classes` | Danh sách hạng để thi thử và ôn thi |
| 3 | GET | `/courses` | Danh sách khóa học và giá "từ" |
| 4 | GET | `/courses/{slug}` | Chi tiết khóa học, các gói và giá |
| 5 | GET | `/question-sets` | Danh sách bộ đề |
| 6 | GET | `/question-sets/{code}/questions` | Câu hỏi trong bộ đề, phân trang 50 |
| 7 | GET | `/questions/{number}` | Chi tiết một câu |
| 8 | GET | `/questions` | Lấy nhiều câu một lần (chấm bài) |
| 9 | GET | `/questions/index` | Sitemap |
| 10 | POST | `/exams` | Bốc đề thi thử |
| 11 | GET | `/exam-schedules` | Lịch thi |
| 12 | POST | `/leads` | Gửi đăng ký tư vấn |
| 13 | GET | `/questions/{number}/image` | Hình của câu hỏi (cần khóa API, web tải hộ trình duyệt) |

Đã cài đặt trong `routes/api.php`, dữ liệu lấy từ database (xem README, mục "API dữ liệu").

---

## 3. Thông tin chung

### 1) `GET /site`

```json
{
  "data": {
    "name": "AMI Đi Thi Bằng Lái",
    "title": "AMI Đi Thi Bằng Lái - Hệ Thống Đào Tạo & Sát Hạch GPLX",
    "description": "Đào tạo và ôn thi bằng lái xe cùng AMI...",
    "hotline": "0987.666.666",
    "email": "hotro@amidithibanglai.vn",
    "website": "www.amidithibanglai.vn",
    "address": "Số 188 Đường Nguyễn Văn Linh, Quận Hải Châu / Chi nhánh Toàn Quốc",
    "hours": "07:30 – 21:00 (Tất cả các ngày trong tuần, kể cả T7 & CN)",
    "lead_interests": ["Hạng B - Ô tô số tự động (B1 cũ)", "Hạng B - Ô tô số sàn (B2 cũ)"],
    "stats": [{ "value": "180.000+", "label": "Học viên đã tốt nghiệp" }]
  }
}
```

`GA_MEASUREMENT_ID`, `GOOGLE_SITE_VERIFICATION`, `SEO_INDEXABLE` vẫn nằm trong `.env`.

---

## 4. Hạng, khóa học, gói và giá

Số hạng, số khóa và số gói **không cố định**. Web lặp theo dữ liệu trả về.

### 2) `GET /license-classes`

```json
{
  "data": [
    {
      "code": "B",
      "name": "B",
      "description": "Ô tô đến 8 chỗ, tải ≤ 3.500 kg",
      "question_set": "oto",
      "exam": {
        "total": 50,
        "minutes": 33,
        "pass_score": 45,
        "critical_count": 1,
        "structure": [
          { "chapters": [1], "count": 13 },
          { "chapters": [2], "count": 2 },
          { "chapters": [3], "count": 2 },
          { "chapters": [4], "count": 2 },
          { "chapters": [5], "count": 15 },
          { "chapters": [6], "count": 15 }
        ]
      }
    }
  ]
}
```

Ràng buộc: tổng `structure[].count` + `critical_count` = `total`.

Dữ liệu khởi tạo (theo cấu hình hiện tại):

| code | name | bộ đề | tổng | phút | đạt | Ch1 | Ch2 | Ch3 | Ch4 | Ch5 | Ch6 | điểm liệt |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| A1 | A1, A | A1 | 40 | 27 | 36 | 13 | 2 | 1 (Ch3+4) | – | 13 | 10 | 1 |
| B1 | B1 | B1 | 50 | 33 | 45 | 17 | 2 | 2 (Ch3+4) | – | 16 | 12 | 1 |
| B | B | oto | 50 | 33 | 45 | 13 | 2 | 2 | 2 | 15 | 15 | 1 |
| C1 | C1 | oto | 60 | 40 | 54 | 17 | 2 | 4 | 2 | 17 | 17 | 1 |
| C | C | oto | 70 | 47 | 63 | 18 | 2 | 3 | 2 | 25 | 19 | 1 |
| D | D1, D2, D | oto | 80 | 53 | 72 | 18 | 2 | 3 | 2 | 29 | 25 | 1 |
| BE | BE, C1E, CE, D1E, D2E, DE | oto | 90 | 60 | 81 | 20 | 2 | 4 | 2 | 33 | 28 | 1 |

### 3) `GET /courses`

```json
{
  "data": [
    {
      "slug": "hang-b",
      "code": "B",
      "name": "Khóa học Hạng B",
      "title": "Bằng Lái Hạng B",
      "kicker": "Ô tô số tự động & số sàn",
      "icon": "car",
      "featured": true,
      "button_label": "Đăng Ký Ngay",
      "features": ["Học thực hành 1 thầy / 1 trò / 1 xe", "Cam kết không phát sinh chi phí phụ"],
      "price_from": { "amount": 16900000, "currency": "VND" }
    }
  ]
}
```

- `price_from` là giá thấp nhất trong các gói đang bật, do API tính.
- `features` là văn bản thuần, không chứa HTML.

### 4) `GET /courses/{slug}`

Gồm các trường như trên, cộng:

```json
{
  "data": {
    "slug": "hang-b",
    "description": "(Ô tô chở người đến 8 chỗ, không kể người lái; ...)",
    "seo_description": "Học lái xe ô tô hạng B số tự động và số sàn tại AMI...",
    "price_note": "Giá và quyền lợi minh họa; vui lòng xác nhận với tư vấn viên.",
    "packages": [
      {
        "code": "pho-thong",
        "name": "Phổ thông",
        "description": "Tự tin học cùng nền tảng...",
        "featured": false,
        "theme": "light",
        "price": { "amount": 16900000, "original_amount": null, "currency": "VND", "unit": "khóa" },
        "benefit_groups": [
          { "label": "QUYỀN LỢI", "items": ["Tư vấn chọn hạng và trường", "Luyện sa hình"] }
        ]
      }
    ]
  }
}
```

- Giá khai riêng cho **từng gói của từng khóa**. Bỏ cách tính hệ số `multiplier`.
- `original_amount`: giá trước khuyến mãi, `null` nếu không có.
- `theme`: `light` | `dark`. `featured: true` hiện nhãn "Đề xuất".

Giá khởi tạo (đang là giá minh họa):

| Khóa | Phổ thông | Đồng hành | An tâm |
|---|---|---|---|
| hang-a1 | 750000 | 860000 | 980000 |
| hang-b | 16900000 | 19440000 | 21970000 |
| hang-c1-c | 19500000 | 22430000 | 25350000 |

---

## 5. Bộ đề và câu hỏi

"Bộ đề" là ngân hàng câu hỏi theo nhóm hạng: `A1` (250 câu), `B1` (300 câu), `oto` (600 câu).

Quy ước:

- `number` là số câu chính thức 1–600, **không dùng ID database**.
- `slug` dạng `cau-{number}-{14 từ đầu của câu hỏi, không dấu}`. Phải trùng slug đang chạy
  để không mất URL đã được Google lập chỉ mục.
- Câu điểm liệt khác nhau theo bộ: `A1` 20 câu, `B1` 30 câu, `oto` 60 câu.

### 5) `GET /question-sets`

```json
{
  "data": [
    {
      "code": "oto",
      "name": "Bộ 600 câu (B, C1, C, D, E)",
      "short_label": "ô tô",
      "total": 600,
      "critical_total": 60,
      "total_pages": 12,
      "chapters": [
        { "number": 1, "name": "Chương I. Quy định chung và quy tắc giao thông", "count": 180 }
      ]
    }
  ]
}
```

`short_label` dùng để ghép tiêu đề SEO (mục 7): `A1`, `B1`, `ô tô`.

### 6) `GET /question-sets/{code}/questions`

| Query | Kiểu | Ghi chú |
|---|---|---|
| `page` | int | Mặc định 1 |
| `per_page` | int | Mặc định và tối đa 50 |
| `chapter` | int | Lọc theo chương |
| `critical` | 0/1 | Chỉ câu điểm liệt của bộ này |

Sắp theo `number` tăng dần.

```json
{
  "data": [
    {
      "number": 1,
      "slug": "cau-1-phan-cua-duong-bo-duoc-su-dung-...",
      "text": "Phần của đường bộ được sử dụng cho phương tiện giao thông đường bộ đi lại là gì?",
      "chapter": 1,
      "is_critical": false,
      "has_image": false
    }
  ],
  "meta": { "page": 1, "per_page": 50, "total": 600, "total_pages": 12 }
}
```

Trang `/cau-diem-liet` dùng `critical=1` trên bộ `oto` (60 câu = 2 trang API).

### 7) `GET /questions/{number}`

| Query | Ghi chú |
|---|---|
| `set` | Bộ đang ôn, mặc định `oto`. Quyết định `meta.navigation` và `is_critical` |
| `chapter`, `critical` | Giữ đúng bộ lọc khi chuyển câu trước / sau |

```json
{
  "data": {
    "number": 19,
    "slug": "cau-19-...",
    "text": "Hành vi nào dưới đây bị nghiêm cấm?",
    "chapter": { "number": 1, "name": "Chương I. Quy định chung và quy tắc giao thông" },
    "options": ["1. ...", "2. ...", "3. ..."],
    "correct_index": 1,
    "image_url": null,
    "tip": "Mẹo AMI: ...",
    "explanation": { "text": "Rải vật sắc nhọn...", "status": "draft" },
    "sets": ["A1", "B1", "oto"],
    "critical_in": ["A1", "B1", "oto"],
    "is_critical": true,
    "updated_at": "2026-12-01T08:00:00+07:00"
  },
  "meta": {
    "navigation": {
      "position": 1,
      "total": 60,
      "previous": null,
      "next": { "number": 20, "slug": "cau-20-..." }
    }
  }
}
```

- `correct_index` tính từ 0.
- `explanation`: `null` nếu chưa có; `status` là `draft` hoặc `approved`. Trang có giải thích
  `draft` không được lập chỉ mục.
- Câu không thuộc `set` hoặc không khớp bộ lọc trả `404`.

### 8) `GET /questions?numbers=1,19,250`

Trả mảng câu hỏi đầy đủ (như endpoint 7, không có `meta.navigation`), đúng thứ tự yêu cầu,
tối đa 100 câu. Dùng khi chấm bài và xem lại câu sai.

### 9) `GET /questions/index`

Không phân trang, chỉ trả trường nhẹ để tạo sitemap.

```json
{ "data": [ { "number": 1, "slug": "cau-1-...", "is_critical": false, "updated_at": "2026-12-01T08:00:00+07:00" } ] }
```

`is_critical` tính theo bộ `oto`.

### 10) `POST /exams`

```json
{ "license_class": "B" }
```

Trả đề ngẫu nhiên, mỗi lần một khác, **không cache**:

```json
{
  "data": {
    "license_class": "B",
    "total": 50,
    "minutes": 33,
    "pass_score": 45,
    "questions": [ { "number": 3, "text": "...", "options": ["..."], "correct_index": 1, "image_url": null, "tip": "...", "is_critical": false } ]
  }
}
```

Quy tắc bốc đề:

1. Mỗi nhóm trong `structure` lấy ngẫu nhiên đủ `count` câu thuộc bộ đề của hạng, **loại
   toàn bộ 60 câu điểm liệt**.
2. Thêm đúng 1 câu điểm liệt thuộc bộ đề của hạng.
3. Xáo trộn, rồi sắp theo chương.

Web tiếp tục giữ phiên làm bài, đếm giờ và chấm điểm. `correct_index` không được gửi xuống
trình duyệt trước khi nộp bài.

---

## 6. Lịch thi và đăng ký tư vấn

### 11) `GET /exam-schedules`

Query tùy chọn: `license_class=B`, `month=2026-12`, `province=Hà Nội`.

```json
{
  "data": [
    {
      "date": "2026-12-08",
      "province": "Hà Nội",
      "center": "Trung tâm sát hạch Hà Nội (minh họa)",
      "address": "Hà Nội",
      "license_classes": ["A1", "B"]
    }
  ],
  "meta": {
    "filters": {
      "license_classes": ["A1", "B", "C1"],
      "months": ["2026-12", "2027-01"],
      "provinces": ["Cần Thơ", "Đà Nẵng", "Hà Nội", "TP. Hồ Chí Minh"]
    }
  }
}
```

`meta.filters` tính trên toàn bộ lịch, không bị ảnh hưởng bởi tham số lọc.

### 12) `POST /leads`

Header `Idempotency-Key` (UUID) để gửi lại không tạo trùng.

| Trường | Bắt buộc | Giới hạn |
|---|---|---|
| `name` | có | 100 ký tự |
| `phone` | có | `^\+?[0-9][0-9 .\-]{7,16}[0-9]$` |
| `interest` | không | 100 |
| `course_slug` | không | 100 |
| `package_code` | không | 50 |
| `note` | không | 1000 |
| `source` | có | `contact` \| `modal` \| `register` |

Trả `201 { "data": { "id": 1 } }`; gửi lại cùng khóa và cùng nội dung trả `200` với `id` cũ. Ô bẫy bot và giới hạn tần suất vẫn xử lý ở web.
Nếu API lỗi, web phải giữ lại đăng ký (lưu SQLite) và gửi lại sau, không được làm mất khách.

---

## 7. URL trên web

Mỗi câu hỏi có một URL riêng, render sẵn trên máy chủ.

| URL | Nội dung | API |
|---|---|---|
| `/on-thi` | Chọn bộ đề | 5 |
| `/on-thi/{set}?trang=2` | Danh sách 50 câu mỗi trang, lọc `chuong`, `diem-liet` | 6 |
| `/cau-hoi/{slug}?bo=A1` | Chi tiết một câu, nút câu trước / sau | 7 |
| `/cau-diem-liet/{slug}` | Giữ nguyên cho 60 câu điểm liệt | 7 |
| `/thi-thu` | Thi thử (giữ luồng hiện tại) | 2, 8, 10 |

- Mỗi câu chỉ có **một URL chính (canonical)**: câu điểm liệt dùng `/cau-diem-liet/{slug}`,
  câu còn lại dùng `/cau-hoi/{slug}`. Không đưa `?bo=` vào canonical.
- `/cau-hoi/{slug}` của câu điểm liệt chuyển hướng 301 sang `/cau-diem-liet/{slug}`.
- Slug cũ hoặc sai nhưng đúng số câu thì 301 sang slug mới.

### Tiêu đề và mô tả trang câu hỏi

Mục tiêu: khớp kiểu tìm "câu {số} thi bằng lái hạng {hạng}". Áp dụng cho cả `/cau-hoi/{slug}`
và `/cau-diem-liet/{slug}` khi trang được phép lập chỉ mục (xem mục 10).

`{hạng}` ghép từ `short_label` (API 5) của các bộ trong `sets`, ví dụ `A1, B1, ô tô`.
**Chỉ ghi bộ mà câu đó thực sự thuộc về.**

| Thành phần | Mẫu |
|---|---|
| `<title>` | `Câu {number} thi bằng lái {hạng}: đáp án và giải thích` |
| `<h1>` | `Câu {number}: {text}` |
| Meta description | `Câu {number}/600 thi bằng lái {hạng}. {điểm liệt} {text}` (cắt ở 155 ký tự) |
| Breadcrumb | Ôn thi › Bộ đang ôn › Câu {number} |
| Alt hình | `Hình minh họa câu {number}` (không gợi ý đáp án) |

- Chỉ ghi "và giải thích" khi `explanation.status` là `approved`, còn lại dừng ở "đáp án".
- `{điểm liệt}`: nếu `critical_in` không rỗng thì ghi `Câu điểm liệt ({short_label của các bộ đó}).`,
  nếu rỗng thì bỏ.
- Web tự nối ` | AMI Đi Thi Bằng Lái` vào sau tiêu đề.
- Nội dung không đổi theo `?bo=`. Breadcrumb khi không có `?bo=` dùng bộ `oto`.
- `number` là số trong bộ 600. Không dùng vị trí trong bộ A1/B1 làm "số câu".

Ví dụ:

| Câu | `<title>` (khi chưa có giải thích được duyệt) | `<h1>` |
|---|---|---|
| 19 | `Câu 19 thi bằng lái A1, B1, ô tô: đáp án` | `Câu 19: Hành vi nào dưới đây bị nghiêm cấm?` |
| 301 | `Câu 301 thi bằng lái ô tô: đáp án` | `Câu 301: Biển nào cấm các loại xe cơ giới đi vào, trừ xe máy hai bánh, xe gắn máy và các loại xe ưu tiên theo quy định?` |

### Để Google tìm thấy

- Sitemap có đủ URL chính của các câu được lập chỉ mục, `lastmod` lấy từ `updated_at`.
- Trang `/on-thi/{set}` liên kết tới từng câu bằng thẻ `<a href>` render sẵn, kể cả nút phân trang.
- Mỗi trang danh sách (`?trang=2`...) tự làm canonical của chính nó, tiêu đề
  `Ôn thi bằng lái {short_label}: trang {page}/{total_pages}`.
- Trang danh sách có lọc `chuong`, `diem-liet` đặt `noindex, follow`.

## 8. Cache và xử lý lỗi (phía web)

| Dữ liệu | Thời gian cache |
|---|---|
| `/site`, `/license-classes`, `/question-sets`, câu hỏi | 24 giờ |
| `/courses`, `/courses/{slug}` (có giá) | 5 phút |
| `/exam-schedules` | 15 phút |
| `POST /exams`, `POST /leads` | Không cache |

- Timeout 3 giây, thử lại 1 lần với `GET`.
- API lỗi thì dùng bản cache cũ. Không có cache thì trả `503`, không trả `404`.
- Riêng giá: không hiện bản cache quá 24 giờ, thay bằng "Liên hệ".

### Try/catch khi web gọi API

Mọi lời gọi đi qua một lớp duy nhất, bắt riêng từng loại lỗi:

```php
try {
    $response = Http::baseUrl(config('api.url'))->withToken(config('api.key'))
        ->acceptJson()->timeout(3)->get($path, $query)->throw();
} catch (ConnectionException $e) {   // mất mạng, DNS, quá thời gian chờ
    throw ApiException::unreachable($resource, $e);
} catch (RequestException $e) {      // API trả 4xx, 5xx
    throw ApiException::fromResponse($resource, $e->response);
}

if (! is_array($response->json('data'))) {   // JSON hỏng hoặc thiếu trường
    throw ApiException::invalidPayload($resource);
}
```

`{resource}` là tên dữ liệu người dùng hiểu được: bảng giá, danh sách câu hỏi, lịch thi...

| Tình huống | Web trả | Thông báo cho người dùng |
|---|---|---|
| Không kết nối được / quá thời gian | 503 | Không kết nối được máy chủ để tải {resource}. Vui lòng thử lại sau ít phút. |
| `401` | 503 | Không tải được {resource} do lỗi cấu hình hệ thống. AMI đã ghi nhận. |
| `404` | 404 | Dùng `message` của API |
| `422` | 422 | Hiện lỗi ngay tại trường tương ứng trong `details` |
| `429` | 429 | Hệ thống đang nhận quá nhiều yêu cầu. Thử lại sau {seconds} giây. |
| `500`, `503` | 503 | Máy chủ dữ liệu đang lỗi nên chưa tải được {resource}. Mã tra cứu: {request_id}. |
| JSON hỏng, thiếu trường | 502 | Dữ liệu {resource} nhận về không đúng định dạng. Mã tra cứu: {request_id}. |

- Mỗi lỗi ghi log đủ: endpoint, tham số (che số điện thoại), HTTP, `code`, `request_id`,
  thời gian chờ, exception gốc. `401` và JSON hỏng ghi mức `critical`.
- Không `catch` rồi bỏ qua, không thay dữ liệu lỗi bằng mảng rỗng.
- Chỉ phần phụ thuộc bị ảnh hưởng: giá lỗi thì trang khóa học vẫn hiện, giá ghi "Liên hệ";
  `/site` lỗi thì header, footer dùng bản dự phòng.
- API thi thử trong web (`/thi-thu/api/*`) trả `{ "code", "message", "request_id" }` theo
  bảng trên; `resources/js/exam/api.js` hiện đúng `message` đó, kể cả khi phản hồi không
  phải JSON (ghi kèm mã HTTP).
- `POST /leads` lỗi: lưu SQLite và vẫn báo khách đã nhận đăng ký; lỗi chi tiết chỉ ghi log.
  Lỗi `422` thì báo cho khách sửa.

## 9. Việc cần sửa ở web

| Hiện tại | Chuyển sang |
|---|---|
| `QuestionBank`, `CriticalQuestions` | Lớp gọi API 5–9 |
| `ExamBuilder` | API 10 |
| `config/quiz.php` (hạng, chương) | API 2, 5. Giữ lại phần `limits` |
| `config/courses.php`, `CourseController` | API 3, 4 |
| `config/schedule.php`, `ScheduleController`, `PageController` | API 11 |
| `config/site.php` | API 1 |
| `LeadController` | API 12 |
| `SeoController` | Thêm URL từ API 3, 9 |
| `pages/critical/show.blade.php` | Đổi tiêu đề, `<h1>`, mô tả theo mục 7 |
| Hình trong `resources/quiz/image` (318 câu) | `image_url` từ API |
| `course.blade.php`, `courses.blade.php`, `home/categories.blade.php` | Bỏ chữ cố định "3 gói", tên hạng; chỉnh lưới theo số lượng động |
| `.env` | Thêm `API_BASE_URL`, `API_KEY` |
| (mới) lớp gọi API, `ApiException`, trang lỗi `502`, `503`, `429` | Theo mục 8 |
| `resources/js/exam/api.js` | Bỏ thông báo chung "Có lỗi xảy ra" |

Chế độ thi thử vẫn tải hình qua `/thi-thu/api/hinh/...` để không lộ số câu.

## 10. Cần chốt trước khi làm

1. **Công khai 600 câu:** mỗi câu có URL riêng thì Google và công cụ cào đọc được toàn bộ
   câu hỏi kèm đáp án. Hiện chỉ 60 câu điểm liệt được công khai. Chọn một:
   - Công khai và cho lập chỉ mục (lợi SEO, mất bảo vệ bộ đề).
   - Có URL riêng nhưng `noindex`, đáp án chỉ hiện sau khi chọn (vẫn cào được nếu cố).
2. **Nghĩa của "bộ đề":** tài liệu này hiểu là 3 ngân hàng câu theo hạng. Nếu cần các đề cố
   định "Đề số 1, 2, 3..." thì phải thêm endpoint danh sách đề.
3. **Nội dung biên tập** (mẹo ôn thi, thẻ trải nghiệm, lý do chọn AMI) đang viết trong
   giao diện, chưa đưa vào API.
