# Đặc tả luồng nghiệp vụ & use case — Nền tảng quản lý học viên AMI

> **Loại tài liệu:** đặc tả BA (Business Analysis) dạng biểu đồ, dành cho cả người đọc và AI thực thi.
> **Nguồn gốc:** suy ra từ [Kế hoạch triển khai nghiệp vụ AMI](ke-hoach-trien-khai-nghiep-vu-ami.md) (cập nhật 09/12/2026) và đối chiếu mã nguồn ngày 10/12/2026.
> **Kênh sử dụng (chốt 10/12/2026):** học viên và giáo viên dùng **app** (MVP xây cả hai), admin dùng admin web; không có web cho học viên/giáo viên. Push thiết kế sẵn, bật gửi khi app ra mắt.
> **Khi hai tài liệu mâu thuẫn:** tài liệu kế hoạch là nguồn quyết định nghiệp vụ; tài liệu này phải được sửa theo. Khi mã nguồn khác tài liệu, ghi rõ ở mục [14. Truy vết](#14-truy-vết-use-case--đợt--hiện-trạng-mã-nguồn).

---

## 0. Hướng dẫn đọc (bắt buộc đọc trước khi dùng tài liệu)

### 0.1 Quy ước định danh

| Tiền tố | Ý nghĩa | Ví dụ |
| --- | --- | --- |
| `ACT-*` | Tác nhân (actor) | `ACT-ADMIN` |
| `UC-SYS-*`, `UC-ADM-*`, `UC-STU-*`, `UC-TEA-*`, `UC-GST-*` | Use case của Hệ thống / Admin / Học viên / Giáo viên / Khách | `UC-ADM-03` |
| `ST-*` | Máy trạng thái | `ST-LEAD` |
| `BR-*` | Quy tắc nghiệp vụ (business rule) | `BR-07` |
| `OPEN-*` | Câu hỏi **chưa chốt** | `OPEN-3` |

### 0.2 Nhãn trạng thái triển khai

| Nhãn | Ý nghĩa |
| --- | --- |
| **[ĐÃ LÀM]** | Đã có trong mã nguồn; mô tả ở đây phản ánh hành vi thực tế. |
| **[KẾ HOẠCH · Đợt N]** | Quyết định nghiệp vụ đã chốt, chưa có mã nguồn; triển khai ở đợt N. |
| **[CHƯA CHỐT]** | Phụ thuộc câu hỏi `OPEN-*`; **không được tự quyết**. |

### 0.3 Chỉ dẫn cho AI khi dùng tài liệu này để lập trình

1. Chỉ triển khai use case có nhãn **[ĐÃ LÀM]** (khi sửa) hoặc **[KẾ HOẠCH]** thuộc đợt đang làm. Không triển khai trước đợt sau nếu người dùng không yêu cầu.
2. Gặp bước gắn `OPEN-*`: **dừng và hỏi người dùng**, hoặc làm sao cho quy tắc đó cấu hình được; không tự chọn một đáp án rồi coi là đã chốt.
3. Tên bảng ở mục 10 là **nhóm khái niệm**, không bắt buộc; khảo sát migration hiện có trước khi tạo bảng (ví dụ `exam_schools` sẽ được tái sử dụng làm "trường đối tác").
4. Mọi quy tắc `BR-*` là ràng buộc phải có test hồi quy khi triển khai (xem CLAUDE.md, mục Test Enforcement).
5. Tuân thủ CLAUDE.md: giao diện admin dùng modal iframe, trường tỉnh/phường dùng `App\Support\VietnamAddress` và partial `admin.partials.address-fields`.
6. Biểu đồ viết bằng Mermaid. Văn bản bên dưới mỗi biểu đồ là đặc tả chính thức; biểu đồ là minh họa. Nếu hai thứ lệch nhau, **văn bản thắng**.
7. Học viên và giáo viên chỉ dùng app: làm API `/v1` trước, màn hình app sau; **không** tạo giao diện web (Blade) cho học viên/giáo viên.

---

## 1. Tác nhân

| ID | Tác nhân | Kênh | Xác thực | Mô tả |
| --- | --- | --- | --- | --- |
| `ACT-GUEST` | Khách (người quan tâm) | Website AMI, app (qua API) | API key ứng dụng, không có tài khoản | Để lại thông tin liên hệ → tạo lead. |
| `ACT-ADMIN` | Admin AMI | Admin web `/admin` | Guard `admin` (session) **[ĐÃ LÀM]** | Quản lý lead, hồ sơ, tài khoản, trường, tài chính, thi, GPLX. |
| `ACT-ADMIN-*` | Vai trò admin nội bộ: Quản trị (`ACT-ADMIN-SUPER`), Tư vấn (`ACT-ADMIN-SALES`), Kế toán (`ACT-ADMIN-ACC`) | Admin web | Guard `admin` + vai trò **[KẾ HOẠCH · Đợt 1]** | Hiện `admin_users` chỉ có `is_active`, chưa có vai trò. |
| `ACT-STUDENT` | Học viên | **App học viên** (iOS/Android) qua API `/v1` | Token cá nhân loại học viên (đề xuất Sanctum) **[KẾ HOẠCH · Đợt 1]** | Xem hồ sơ/tiến độ, đặt ca, xem học phí, thi, GPLX. |
| `ACT-TEACHER` | Giáo viên (thuộc trường đối tác) | **App giáo viên** (iOS/Android) qua API `/v1` | Token cá nhân loại giáo viên (đề xuất Sanctum) **[KẾ HOẠCH · Đợt 1]** | Khai ca, xác nhận lượt đặt, điểm danh/tiến độ. |
| `ACT-SCHOOL` | Trường đối tác (đào tạo + thi) | **Ngoài hệ thống trong MVP** | Không có tài khoản | Cung cấp thông tin, xác minh giáo viên, nhận báo cáo do admin xuất. |
| `ACT-SYSTEM` | Hệ thống (scheduler, queue, ràng buộc DB) | Nội bộ | — | Kiểm tra trùng, ghi nhật ký, gửi thông báo, nhắc lịch, tính công nợ. |

---

## 2. Bối cảnh hệ thống

```mermaid
flowchart LR
    GUEST(["Khách<br/>ACT-GUEST"])
    STU(["Học viên<br/>ACT-STUDENT"])
    TEA(["Giáo viên<br/>ACT-TEACHER"])
    ADM(["Admin AMI<br/>ACT-ADMIN"])
    SCH(["Trường đối tác<br/>ACT-SCHOOL<br/>(ngoài hệ thống)"])

    subgraph AMI["Nền tảng AMI (Laravel)"]
        WEB["Website công khai"]
        API["API /v1<br/>API key + token cá nhân"]
        ADMWEB["Admin web<br/>guard admin"]
        STUAPP["App học viên<br/>iOS / Android"]
        TEAAPP["App giáo viên<br/>iOS / Android"]
        CORE[("CSDL nghiệp vụ<br/>+ nhật ký bất biến")]
        JOBS["Queue / Scheduler<br/>email, nhắc lịch"]
    end

    MAIL["Nhà cung cấp email"]
    PUSH["Push tới app HV / GV<br/>(bật khi app ra mắt)"]

    GUEST --> WEB --> API
    STU --> STUAPP -->|token học viên| API
    TEA --> TEAAPP -->|token giáo viên| API
    ADM --> ADMWEB
    API --> CORE
    ADMWEB --> CORE
    CORE --> JOBS --> MAIL
    JOBS -.-> PUSH
    SCH -.->|"thông tin tuyển sinh, lịch thi,<br/>xác minh GV, hoàn thành khóa, kết quả"| ADM
    ADM -.->|"báo cáo hoạt động GV<br/>(cần thỏa thuận dữ liệu, OPEN-7)"| SCH
```

**Ranh giới MVP:** có admin web, **app học viên**, **app giáo viên** và API `/v1` dùng chung cho hai app; lưu token thiết bị cho push (chỉ bật gửi khi app ra mắt). Một app hai vai trò hay hai app riêng: `OPEN-9`. **Ngoài MVP:** web cho học viên/giáo viên, webhook/DAT, nhập Excel hàng loạt, Zalo/SMS, ngân hàng, hoàn tiền/hóa đơn, tài khoản trường đối tác, nhiều trung tâm.

---

## 3. Hành trình tổng thể (end-to-end)

Chuỗi giá trị: **lead → học viên → ghi danh → lịch học → học & tiến độ → học phí/công nợ → hoàn thành khóa → thi → kết quả → GPLX**.

```mermaid
flowchart TD
    subgraph G["Khách / Admin"]
        A1["Gửi liên hệ<br/>UC-GST-01 / UC-ADM-01"]
    end
    subgraph L["Lead — ST-LEAD"]
        L1["Tư vấn, hẹn gặp, ghi chú<br/>UC-ADM-02"]
        L2{"Kết quả?"}
        L3["Thất bại<br/>(bắt buộc lý do)"]
        L4["Đã chốt"]
    end
    subgraph H["Hồ sơ học viên — ST-STUDENT"]
        H1["Chuyển lead → hồ sơ<br/>UC-ADM-03"]
        H2["Bổ sung giấy tờ<br/>UC-ADM-04"]
        H3["Tạo/duyệt & liên kết tài khoản<br/>UC-ADM-05"]
        H4["Ghi danh khóa tại trường<br/>UC-ADM-08"]
        H5["Lập học phí & đợt thu<br/>UC-ADM-10"]
    end
    subgraph D["Đào tạo"]
        D1["GV khai ca<br/>UC-TEA-03"]
        D2["HV đặt ca<br/>UC-STU-04"]
        D3["GV xác nhận<br/>UC-TEA-04"]
        D4["Học, điểm danh, tiến độ<br/>UC-TEA-05"]
        D5["Trường xác nhận hoàn thành khóa<br/>UC-ADM-11"]
    end
    subgraph T["Thi & GPLX"]
        T1["Ghi nhận đăng ký thi<br/>+ cảnh báo điều kiện<br/>UC-ADM-12"]
        T2["Nhập kết quả từng phần"]
        T3{"Đỗ tất cả phần?"}
        T4["Thi lại phần trượt"]
        T5["Theo dõi GPLX → giao bằng<br/>UC-ADM-13"]
    end

    A1 --> L1 --> L2
    L2 -->|thất bại| L3
    L2 -->|chốt| L4 --> H1 --> H2 --> H4
    H1 --> H3
    H4 --> H5
    H4 --> D2
    D1 --> D2 --> D3 --> D4
    D4 -->|lặp theo định mức buổi| D2
    D4 --> D5 --> T1 --> T2 --> T3
    T3 -->|không| T4 --> T2
    T3 -->|có| T5
    H5 -. "công nợ: cảnh báo<br/>(có chặn hay không: OPEN-5)" .-> T1
```

---

## 4. Sơ đồ use case tổng quan

> Mermaid không có ký pháp use case UML; dùng `flowchart`: hình tròn đầu-cuối = tác nhân, hình chữ nhật bo = use case. Mũi tên nét đứt = tác nhân phụ (secondary).

```mermaid
flowchart LR
    GUEST(["Khách"])
    STU(["Học viên"])
    TEA(["Giáo viên"])
    ADM(["Admin"])
    SYS(["Hệ thống"])

    subgraph UCG["Khách"]
        GST01("UC-GST-01 Gửi liên hệ / đăng ký tư vấn")
        GST02("UC-GST-02 Xem trường, khóa, lịch thi công khai")
    end
    subgraph UCS["Học viên"]
        STU01("UC-STU-01 Tự đăng ký + xác minh email")
        STU02("UC-STU-02 Đăng nhập / đăng xuất")
        STU03("UC-STU-03 Xem hồ sơ & tiến độ")
        STU04("UC-STU-04 Xem ca trống & đặt ca")
        STU05("UC-STU-05 Hủy lượt đặt")
        STU06("UC-STU-06 Xem học phí & công nợ")
        STU07("UC-STU-07 Xem lịch thi, kết quả, GPLX")
        STU08("UC-STU-08 Xem thông báo")
    end
    subgraph UCT["Giáo viên"]
        TEA01("UC-TEA-01 Tự đăng ký, chọn trường")
        TEA02("UC-TEA-02 Đăng nhập app GV")
        TEA03("UC-TEA-03 Tạo / sửa / xóa ca")
        TEA04("UC-TEA-04 Xác nhận / từ chối lượt đặt")
        TEA05("UC-TEA-05 Điểm danh & ghi tiến độ")
        TEA06("UC-TEA-06 Xem lịch dạy")
        TEA07("UC-TEA-07 Xem thông báo")
    end
    subgraph UCA["Admin"]
        ADM01("UC-ADM-01 Tạo lead")
        ADM02("UC-ADM-02 Xử lý & chăm sóc lead")
        ADM03("UC-ADM-03 Chuyển lead → hồ sơ")
        ADM04("UC-ADM-04 Quản lý hồ sơ & giấy tờ")
        ADM05("UC-ADM-05 Tài khoản HV: tạo, đặt lại MK, duyệt, liên kết")
        ADM06("UC-ADM-06 Duyệt / khóa giáo viên")
        ADM07("UC-ADM-07 Danh mục trường đối tác")
        ADM08("UC-ADM-08 Ghi danh khóa tại trường")
        ADM09("UC-ADM-09 Chuyển trạng thái hồ sơ + ngoại lệ")
        ADM10("UC-ADM-10 Học phí, thu, điều chỉnh, công nợ")
        ADM11("UC-ADM-11 Nhập xác nhận hoàn thành khóa")
        ADM12("UC-ADM-12 Kỳ thi, điều kiện, kết quả")
        ADM13("UC-ADM-13 Theo dõi & giao GPLX")
        ADM14("UC-ADM-14 Báo cáo hoạt động GV theo trường")
        ADM15("UC-ADM-15 Quản lý tài khoản & vai trò admin")
        ADM16("UC-ADM-16 Theo dõi lịch, điều chỉnh tiến độ")
    end
    subgraph UCY["Hệ thống"]
        SYS01("UC-SYS-01 Chuẩn hóa SĐT & phát hiện trùng")
        SYS02("UC-SYS-02 Ghi nhật ký bất biến")
        SYS03("UC-SYS-03 Gửi thông báo sau commit")
        SYS04("UC-SYS-04 Nhắc lịch học / thi")
        SYS05("UC-SYS-05 Hủy lượt đặt khi ca đổi / xóa")
        SYS06("UC-SYS-06 Tính công nợ")
        SYS07("UC-SYS-07 Kiểm tra & chụp điều kiện")
        SYS08("UC-SYS-08 Kiểm soát truy cập theo chủ sở hữu")
        SYS09("UC-SYS-09 Token thiết bị & gửi push")
    end

    GUEST --- GST01 & GST02
    STU --- STU01 & STU02 & STU03 & STU04 & STU05 & STU06 & STU07 & STU08
    TEA --- TEA01 & TEA02 & TEA03 & TEA04 & TEA05 & TEA06 & TEA07
    ADM --- ADM01 & ADM02 & ADM03 & ADM04 & ADM05 & ADM06 & ADM07 & ADM08
    ADM --- ADM09 & ADM10 & ADM11 & ADM12 & ADM13 & ADM14 & ADM15 & ADM16
    SYS --- SYS01 & SYS02 & SYS03 & SYS04 & SYS05 & SYS06 & SYS07 & SYS08 & SYS09

    GST01 -.->|include| SYS01
    ADM03 -.->|include| SYS01
    TEA03 -.->|extend khi ca có lượt đặt| SYS05
    SYS05 -.->|include| SYS03
    SYS03 -.->|extend khi bật push| SYS09
    STU04 -.->|include| SYS08
    ADM12 -.->|include| SYS07
    ADM10 -.->|include| SYS06
```

---

## 5. Use case — Hệ thống (`ACT-SYSTEM`)

Các use case hệ thống không do người bấm trực tiếp; chúng là **hành vi bắt buộc** đi kèm use case của người dùng.

### UC-SYS-01 · Chuẩn hóa SĐT & phát hiện trùng — **[ĐÃ LÀM]** (lead, hồ sơ)

- **Kích hoạt:** mỗi lần lưu `Lead` hoặc `Student` (hook `saving`); khi xem lead; khi chuyển lead → hồ sơ.
- **Hành vi:** tính `phone_normalized = Lead::normalizePhone(phone)`. Danh sách lead hiển thị `duplicate_count` (số lead khác cùng `phone_normalized`). Màn hình chi tiết lead hiển thị tối đa 5 lead trùng.
- **Quy tắc:** `BR-01`, `BR-05`.
- **Chưa làm:** gộp lead trùng **[KẾ HOẠCH · Đợt 1]**; trùng theo email khi tiếp nhận lead (hiện chỉ trùng SĐT ở danh sách; email được kiểm tra khi chuyển hồ sơ).

### UC-SYS-02 · Ghi nhật ký bất biến — **[ĐÃ LÀM]** cho lead, **[KẾ HOẠCH]** cho các thực thể khác

- Lead: bảng `lead_activities` (`type ∈ created, note, status, assignment, appointment, contact, converted`), chỉ có `created_at`, không sửa/xóa.
- Mở rộng (đợt 1–4): `status_history` của hồ sơ, `audit_events` cho liên kết tài khoản, đặt lại mật khẩu, điều chỉnh tiền, ngoại lệ dự thi, sửa tiến độ.
- **Quy tắc:** `BR-02`. **Không** ghi mật khẩu hoặc dữ liệu nhạy cảm vào nhật ký (`BR-21`).

### UC-SYS-03 · Gửi thông báo sau commit — **[KẾ HOẠCH · Đợt 2]**

```mermaid
sequenceDiagram
    autonumber
    participant UC as Use case nghiệp vụ
    participant DB as CSDL (transaction)
    participant Q as Queue
    participant N as notifications (lưu trong hệ thống)
    participant M as Email provider

    UC->>DB: BEGIN, thay đổi dữ liệu, ghi nhật ký
    UC->>DB: tạo bản ghi notification (chờ gửi)
    DB-->>UC: COMMIT thành công
    UC->>Q: dispatch job (afterCommit)
    Q->>N: đánh dấu đã tạo, hiển thị qua API "thông báo của tôi"
    Q->>M: gửi email (khóa chống trùng = notification_id)
    alt gửi lỗi
        M-->>Q: lỗi
        Q->>Q: retry có giới hạn, không tạo bản ghi mới
    end
```

- **Quy tắc:** `BR-13` (không gửi trước khi commit), `BR-14` (chống gửi trùng khi job chạy lại). Push: xem UC-SYS-09 (thiết kế sẵn, chỉ gửi khi app ra mắt).

### UC-SYS-04 · Nhắc lịch học / thi — **[KẾ HOẠCH · Đợt 2]**

- Scheduler chạy định kỳ theo **múi giờ `Asia/Ho_Chi_Minh`**, chọn lượt đặt `Xác nhận` / kỳ thi sắp diễn ra trong cửa sổ nhắc, tạo thông báo qua UC-SYS-03.
- Mỗi (lượt đặt, mốc nhắc) chỉ gửi một lần (`BR-14`). Thời điểm nhắc cụ thể: chốt ở đợt 0.

### UC-SYS-05 · Hủy lượt đặt khi ca bị sửa / xóa — **[KẾ HOẠCH · Đợt 2]**

- Trong **cùng transaction** với việc sửa/xóa ca: mọi lượt đặt còn hiệu lực (`Chờ xác nhận`, `Xác nhận`) chuyển `GV hủy`, ghi lịch sử, tạo thông báo yêu cầu học viên đặt lại.
- **Không** tự chuyển học viên sang giờ mới (`BR-11`). Lượt nào bị ảnh hưởng khi chỉ sửa nhỏ (ví dụ đổi ghi chú): `OPEN-4`.

### UC-SYS-06 · Tính công nợ — **[KẾ HOẠCH · Đợt 3]**

- `Công nợ = Σ số phải thu (học phí theo hồ sơ + phí phát sinh) − Σ khoản thu hợp lệ`.
- Khoản thu đã bị điều chỉnh/đảo không bị xóa; tính bằng bút toán điều chỉnh (`BR-16`). Song song theo dõi **số phải trả trường** theo từng ghi danh (chỉ theo dõi).

### UC-SYS-07 · Kiểm tra & chụp điều kiện — **[KẾ HOẠCH · Đợt 1 (hồ sơ), Đợt 4 (dự thi)]**

```mermaid
flowchart TD
    S([Yêu cầu chuyển trạng thái / ghi nhận dự thi]) --> C{"Kiểm tra điều kiện<br/>giấy tờ đủ & còn hạn?<br/>còn nợ?<br/>trường đã xác nhận hoàn thành khóa?"}
    C -->|đạt tất cả| OK[Thực hiện chuyển]
    C -->|thiếu ≥ 1| W["Hiển thị CẢNH BÁO<br/>liệt kê từng điều kiện thiếu"]
    W --> D{"Admin chọn duyệt ngoại lệ?"}
    D -->|không| X([Hủy thao tác])
    D -->|có| R{"Đã nhập lý do?"}
    R -->|chưa| W
    R -->|rồi| E["Ghi quyết định ngoại lệ:<br/>người, lý do, thời điểm, danh sách điều kiện thiếu"]
    E --> OK
    OK --> SNAP["Lưu ảnh chụp điều kiện tại thời điểm chốt<br/>(snapshot, không tính lại)"]
    SNAP --> LOG["Ghi status_history / audit_events"]
```

- **Quy tắc:** `BR-15` — điều kiện là **cảnh báo**, không phải chặn cứng; áp dụng thống nhất toàn hệ thống. Ngoại lệ: có thể giới hạn theo vai trò admin (đợt 1).

### UC-SYS-08 · Kiểm soát truy cập theo chủ sở hữu — **[KẾ HOẠCH · Đợt 1]**

- Mọi API cá nhân lọc theo `student_id` của **tài khoản đã duyệt và đã liên kết**; tài khoản A không bao giờ đọc được dữ liệu hồ sơ B (trả 404, không lộ sự tồn tại).
- Giáo viên chỉ thấy ca/lượt đặt/buổi học của chính mình. Token học viên không gọi được API giáo viên và ngược lại (`BR-25`).
- API key ứng dụng (`VerifyApiKey`, hiện có) **không thay thế** xác thực người dùng (`BR-20`). Không bật cache dùng chung cho dữ liệu cá nhân.

### UC-SYS-09 · Token thiết bị & gửi push — **[KẾ HOẠCH · Đợt 2: lưu token]**, **[KẾ HOẠCH · Đợt 5: bật gửi khi app ra mắt]**

```mermaid
sequenceDiagram
    autonumber
    participant APP as App học viên / App giáo viên
    participant API as API /v1 (token)
    participant DB as device_tokens
    participant Q as Queue (UC-SYS-03)
    participant P as Dịch vụ push (vd. FCM)

    APP->>API: Sau đăng nhập: POST token thiết bị (nền tảng, phiên bản app)
    API->>DB: Lưu / cập nhật token gắn với tài khoản
    APP->>API: Đăng xuất: DELETE token
    API->>DB: Xóa token của thiết bị
    Q->>Q: Có thông báo mới (sau commit)
    alt Cờ bật push đang TẮT (trước khi app ra mắt)
        Q->>Q: Chỉ lưu thông báo trong hệ thống + email
    else Cờ bật push đang BẬT
        Q->>DB: Lấy token còn hiệu lực của người nhận
        Q->>P: Gửi push (không chứa dữ liệu nhạy cảm)
        alt Token không còn hợp lệ
            P-->>Q: Lỗi token
            Q->>DB: Xóa token
        end
    end
```

- **Kích hoạt:** đăng nhập/đăng xuất trên app (UC-STU-02, UC-TEA-02); mọi thông báo đi qua UC-SYS-03.
- **Quy tắc:** `BR-14` (không gửi trùng), `BR-26` (chỉ gửi khi bật cờ, nội dung không nhạy cảm). Nhiều thiết bị trên một tài khoản: gửi tới tất cả token còn hiệu lực.
- Dịch vụ push và tài khoản store: `OPEN-9`.

---

## 6. Use case — Admin (`ACT-ADMIN`)

### UC-ADM-01 · Tạo lead — **[ĐÃ LÀM]**

| Mục | Nội dung |
| --- | --- |
| Tiền điều kiện | Admin đăng nhập, `is_active = true`. |
| Luồng chính | 1. Mở `admin.leads.create` (modal iframe). 2. Nhập tên, SĐT, email, nhu cầu hạng/khóa, địa chỉ (tỉnh → phường qua `admin.address.wards`), người phụ trách. 3. Lưu (`admin.leads.store`). 4. Hệ thống chuẩn hóa SĐT (UC-SYS-01), ghi `lead_activities.created` (kèm "Phân công cho …" nếu có). |
| Hậu điều kiện | Lead trạng thái `Mới`. |
| Quy tắc | `BR-01`, `BR-02`, `BR-22` (địa chỉ theo bộ dữ liệu 34 tỉnh). |

### UC-ADM-02 · Xử lý & chăm sóc lead — **[ĐÃ LÀM]**

```mermaid
sequenceDiagram
    autonumber
    actor A as Admin (tư vấn)
    participant UI as Modal lead (iframe)
    participant C as LeadController@update
    participant DB as leads / lead_activities

    A->>UI: Mở chi tiết lead (admin.leads.show)
    UI->>DB: Đọc lead + 5 lead trùng SĐT + nhật ký
    A->>UI: Đổi trạng thái / phân công / lịch hẹn / liên hệ
    UI->>C: PUT admin.leads.update
    C->>C: Validate: status ∈ LeadStatus<br/>appointment_at bắt buộc nếu "Hẹn gặp"<br/>lost_reason bắt buộc nếu "Thất bại"
    alt Lead đã chuyển hồ sơ và đổi trạng thái
        C-->>UI: Lỗi "Lead đã chuyển hồ sơ, không thể đổi trạng thái."
    else Hợp lệ
        C->>DB: BEGIN
        C->>DB: cập nhật lead (lost_reason = null nếu không "Thất bại")
        C->>DB: log contact / status / assignment / appointment (chỉ mục thay đổi)
        C->>DB: COMMIT
        C-->>UI: "Đã cập nhật lead."
    end
    A->>UI: Thêm ghi chú tiến trình
    UI->>C: POST admin.leads.notes.store
    C->>DB: log note (không sửa/xóa)
```

- **Chưa làm:** nhắc lịch hẹn, giao việc, phân quyền xem lead theo vai trò **[KẾ HOẠCH · Đợt 1]**.

### UC-ADM-03 · Chuyển lead → hồ sơ học viên — **[ĐÃ LÀM]**

```mermaid
flowchart TD
    S(["Admin bấm Chuyển hồ sơ"]) --> A{"lead.status = Đã chốt?"}
    A -->|không| E1["Lỗi: Chỉ chuyển hồ sơ khi lead ở trạng thái Đã chốt."]
    A -->|có| B{"Lead đã có hồ sơ?"}
    B -->|có| E2["Lỗi: Lead đã được chuyển hồ sơ."]
    B -->|không| C{"Có students trùng<br/>phone_normalized hoặc email?"}
    C -->|có| E3["Lỗi: Đã có hồ sơ #id (tên) trùng SĐT hoặc email."]
    C -->|không| T["BEGIN transaction"]
    T --> D["Tạo students: sao chép tên, SĐT, email, địa chỉ,<br/>license_interest = course ?: interest,<br/>status = new, created_by_admin_id"]
    D --> L["Ghi lead_activities.converted 'Tạo hồ sơ học viên #id'"]
    L --> K["COMMIT"]
    K --> OK(["Lead bị khóa trạng thái; lead KHÔNG bị xóa"])
    D -.->|"vi phạm unique students.lead_id<br/>(bấm 2 lần đồng thời)"| E2
```

- **Quy tắc:** `BR-03`, `BR-04`, `BR-05`. Hồ sơ mới chỉ có thông tin liên hệ + trạng thái `Mới`.

### UC-ADM-04 · Quản lý hồ sơ & giấy tờ — **[ĐÃ LÀM: danh sách]**, **[KẾ HOẠCH · Đợt 1: phần còn lại]**

- Tạo hồ sơ trực tiếp (không qua lead) — vẫn kiểm tra trùng SĐT/email.
- Danh mục giấy tờ: CCCD, ảnh, giấy khám sức khỏe (có hạn), GPLX hiện có (nếu nâng hạng). Mỗi giấy tờ: `Đủ` / `Thiếu` / `Hết hạn` (xem `ST-DOC`).
- Tệp CCCD/ảnh lưu **vùng lưu trữ riêng tư**, không trong `public/` (`BR-23`). Dùng control `uploadfile`.

### UC-ADM-05 · Tài khoản học viên — **[KẾ HOẠCH · Đợt 1]**

```mermaid
sequenceDiagram
    autonumber
    actor A as Admin
    actor H as Học viên
    participant API as API /v1
    participant SYS as Hệ thống
    participant DB as student_accounts / students

    rect rgba(127,127,127,0.08)
    note over A,DB: Nhánh 1 — Admin tạo tài khoản cho hồ sơ có sẵn
    A->>SYS: Tạo tài khoản cho hồ sơ #S (đặt mật khẩu)
    SYS->>DB: account(status=Đã duyệt, student_id=S)
    SYS->>DB: audit: người tạo, thời điểm (không lưu mật khẩu rõ)
    A-->>H: Báo mật khẩu qua kênh riêng (OPEN-6)
    end

    rect rgba(127,127,127,0.08)
    note over H,DB: Nhánh 2 — Học viên tự đăng ký (UC-STU-01) rồi admin duyệt
    H->>API: POST đăng ký + xác minh email
    API->>DB: account(status=Chờ duyệt, student_id=null)
    A->>SYS: Mở danh sách tài khoản chờ duyệt
    SYS->>DB: Gợi ý lead/hồ sơ trùng email/SĐT
    alt Liên kết với hồ sơ có sẵn
        A->>SYS: Liên kết account ↔ hồ sơ #S
    else Chưa có hồ sơ
        A->>SYS: Tạo hồ sơ mới rồi liên kết
    end
    SYS->>DB: account.status = Đã duyệt, audit "liên kết"
    SYS-->>H: Thông báo tài khoản đã kích hoạt
    end

    rect rgba(127,127,127,0.08)
    note over A,DB: Nhánh 3 — Đặt lại mật khẩu
    A->>SYS: Đặt lại mật khẩu cho account
    SYS->>DB: cập nhật hash, vô hiệu phiên/token cũ (theo chính sách)
    SYS->>DB: audit: người thực hiện, thời điểm
    end
```

- **Quy tắc:** `BR-06` (chưa duyệt/chưa liên kết → không xem tiến độ, không đặt lịch), `BR-07` (một tài khoản ↔ một hồ sơ, liên kết/gỡ có lịch sử), `BR-21`.
- **Chưa chốt:** học viên không có email đăng nhập bằng gì (`OPEN-1`); cách giao mật khẩu (`OPEN-6`); không bắt đổi mật khẩu ở lần đăng nhập sau (đã chốt, cần đánh giá lại rủi ro trước phát hành).

### UC-ADM-06 · Duyệt / khóa giáo viên — **[KẾ HOẠCH · Đợt 1]**

```mermaid
flowchart TD
    S([GV tự đăng ký UC-TEA-01<br/>chọn trường, hạng dạy]) --> P["Tài khoản GV: Chờ duyệt"]
    P --> V["Admin liên hệ TRƯỜNG ĐỐI TÁC xác minh:<br/>GV đang công tác tại trường? được dạy hạng nào?"]
    V --> Q{"Trường xác nhận?"}
    Q -->|không| R["Từ chối (ghi lý do)"]
    Q -->|có| OK["Duyệt: GV hoạt động<br/>ghi hạng được dạy, người duyệt, thời điểm"]
    OK --> U{"GV nghỉ / chuyển trường?"}
    U -->|có| L["Khóa tài khoản"] --> C["Hủy ca tương lai theo UC-SYS-05<br/>(báo học viên đặt lại)"]
```

- Quy trình xác minh với trường cần thỏa thuận (`OPEN-7`). Giáo viên chuyển trường: khóa tài khoản cũ; đăng ký lại theo trường mới (cách gộp lịch sử chốt ở đợt 0).

### UC-ADM-07 · Danh mục trường đối tác — **[ĐÃ LÀM một phần]**, **[KẾ HOẠCH · Đợt 1]**

- Hiện có `exam_schools (code, name, province, address, phone)` + nhập dữ liệu (`ExamSchoolImportController`).
- Bổ sung: hạng được đào tạo, đầu mối liên hệ, trạng thái hợp tác; tỉnh theo `BR-22`. **Một thực thể dùng chung cho đào tạo và thi** (`BR-08`).
- Trước khi gắn đăng ký thi: đổi khóa ngoại `exam_schedules.exam_school_id` từ `cascadeOnDelete` sang chặn xóa (đợt 4).

### UC-ADM-08 · Ghi danh khóa tại trường — **[KẾ HOẠCH · Đợt 1]**

- Thuộc tính: trường, hạng, mã khóa của trường, ngày khai giảng/bế giảng, gói học AMI đã bán (định mức buổi), trạng thái (xem `ST-ENROLL`).
- **Quy tắc:** `BR-09` — mỗi hồ sơ có nhiều ghi danh theo thời gian nhưng **tối đa một ghi danh hiệu lực cho mỗi hạng**. Chuyển trường = kết thúc ghi danh cũ + tạo ghi danh mới, giữ lịch sử.
- Không nhầm "khóa học giới thiệu trên website" (`courses`, `course_packages`) với lớp đào tạo vận hành.

### UC-ADM-09 · Chuyển trạng thái hồ sơ + ngoại lệ — **[KẾ HOẠCH · Đợt 1]**

- Theo máy trạng thái `ST-STUDENT` (mục 9). Mỗi chuyển trạng thái chạy UC-SYS-07 và ghi `status_history`.

### UC-ADM-10 · Học phí, thu tiền, điều chỉnh — **[KẾ HOẠCH · Đợt 3]**

```mermaid
sequenceDiagram
    autonumber
    actor K as Admin (kế toán)
    participant SYS as Hệ thống
    participant DB as fee_plans / installments / payments

    K->>SYS: Lập học phí cho hồ sơ (theo ghi danh)
    SYS->>DB: fee_plan: tổng phải thu
    K->>SYS: Lập lịch đợt: cọc, đợt 1..n, hạn
    SYS->>DB: installments
    K->>SYS: Ghi nhận khoản thu (số tiền, phương thức, chứng từ, thời điểm)
    SYS->>DB: payment(valid) + người nhập
    SYS->>SYS: UC-SYS-06 tính lại công nợ
    opt Phí phát sinh (thi lại, học thêm)
        K->>SYS: Thêm khoản phải thu phát sinh + lý do
    end
    opt Nhập nhầm
        K->>SYS: Tạo bút toán điều chỉnh (bắt buộc lý do)
        SYS->>DB: payment gốc giữ nguyên, adjustment tham chiếu payment gốc
        SYS->>DB: audit_events
    end
    K->>SYS: Ghi số phải trả trường theo ghi danh (chỉ theo dõi)
```

- **Ngoài MVP:** hóa đơn, hoàn tiền, đối soát ngân hàng, chi trả cho trường. **Chưa chốt:** công nợ có chặn đặt lịch/dự thi (`OPEN-5`); đỗ nhưng còn nợ (`OPEN-8`).

### UC-ADM-11 · Nhập xác nhận hoàn thành khóa từ trường — **[KẾ HOẠCH · Đợt 4]**

- Admin nhập/đối chiếu xác nhận hoàn thành khóa (kèm DAT, kiểm tra kết thúc khóa) **do trường cung cấp**.
- **Quy tắc:** `BR-12` — đây là căn cứ xét dự thi; tiến độ giáo viên tự khai **không thay thế**.

### UC-ADM-12 · Kỳ thi, điều kiện, kết quả — **[ĐÃ LÀM: lịch thi]**, **[KẾ HOẠCH · Đợt 4: phần còn lại]**

```mermaid
sequenceDiagram
    autonumber
    actor A as Admin
    participant SYS as Hệ thống
    participant DB as exam_schedules / registrations / results
    actor S as Trường đối tác (ngoài HT)

    S-->>A: Thông báo lịch thi & danh sách HV trường đăng ký sát hạch
    A->>SYS: Nhập/chọn kỳ thi (trường, ngày, hạng)
    A->>SYS: Ghi nhận HV vào kỳ thi
    SYS->>SYS: UC-SYS-07: kiểm tra hoàn thành khóa, giấy tờ, công nợ
    alt Thiếu điều kiện
        SYS-->>A: Cảnh báo chi tiết
        A->>SYS: Duyệt ngoại lệ + lý do (hoặc hủy)
    end
    SYS->>DB: registration + snapshot điều kiện + quyết định ngoại lệ
    S-->>A: Kết quả thi
    loop Mỗi phần: lý thuyết, mô phỏng, sa hình, đường trường
        A->>SYS: Nhập Đỗ / Trượt / Vắng cho lần thi
    end
    alt Còn phần trượt
        SYS->>DB: Tạo nhu cầu thi lại CHỈ phần trượt + phí thi lại (UC-ADM-10)
        note over SYS: Kiểm tra thời hạn bảo lưu kết quả theo quy định hiện hành
    else Đỗ tất cả
        SYS->>DB: Hồ sơ → Đỗ, mở theo dõi GPLX (UC-ADM-13)
    end
```

### UC-ADM-13 · Theo dõi & giao GPLX — **[KẾ HOẠCH · Đợt 4]**

- Mốc: `Đỗ → Chờ cấp → Trường đã nhận bằng → Đã giao học viên` (người giao, ngày, hình thức). Xem `ST-LICENSE`. Ai xác nhận đã giao: chốt ở đợt 0.

### UC-ADM-14 · Báo cáo hoạt động giáo viên theo trường — **[KẾ HOẠCH · Đợt 3]** · **[CHƯA CHỐT: OPEN-7]**

- Nội dung: ca đã mở, lượt đặt, buổi đã dạy, điểm danh — lọc theo trường. Admin xuất và gửi trường.
- **Chỉ phát hành sau khi thỏa thuận dữ liệu với trường được xác nhận.**

### UC-ADM-15 · Quản lý tài khoản & vai trò admin — **[ĐÃ LÀM: CRUD tài khoản]**, **[KẾ HOẠCH · Đợt 1: vai trò]**

- Hiện có `admin.users.*` và `is_active` (middleware `EnsureAdminActive`). Thêm vai trò trước khi mở chức năng tài chính / ngoại lệ dự thi.

### UC-ADM-16 · Theo dõi lịch & điều chỉnh tiến độ — **[KẾ HOẠCH · Đợt 2–3]**

- Xem lịch tổng của mọi giáo viên; điều chỉnh tiến độ **bắt buộc lý do**, giữ lịch sử (`BR-02`).

---

## 7. Use case — Học viên (`ACT-STUDENT`) và Khách (`ACT-GUEST`)

> Học viên dùng **app học viên**; mọi use case `UC-STU-*` là màn hình app gọi API `/v1` bằng token học viên. Khách dùng website hoặc app (chưa đăng nhập).

### UC-GST-01 · Gửi liên hệ / đăng ký tư vấn — **[ĐÃ LÀM]**

- `POST /v1/leads` (API key + throttle), `source ∈ {contact, modal, register}` → lead `Mới` (UC-SYS-01).

### UC-GST-02 · Xem thông tin công khai — **[ĐÃ LÀM]**

- `GET /v1/site`, `/license-classes`, `/courses`, `/exam-schedules`, bộ câu hỏi ôn thi… Dữ liệu công khai, cache `private;etag`.

### UC-STU-01 · Tự đăng ký + xác minh email — **[KẾ HOẠCH · Đợt 1]** · **[CHƯA CHỐT: OPEN-1]**

```mermaid
sequenceDiagram
    autonumber
    actor H as Học viên (app)
    participant API as API /v1 (công khai, giới hạn tốc độ)
    participant DB as student_accounts
    participant M as Email

    H->>API: POST đăng ký (họ tên, email, SĐT, mật khẩu)
    API->>API: Validate, rate limit
    alt Email đã tồn tại
        API-->>H: Lỗi trùng email (thông điệp không lộ dữ liệu người khác)
    else Hợp lệ
        API->>DB: account(status=Chưa xác minh)
        API->>M: Gửi liên kết xác minh (có hạn)
        API-->>H: 201 — kiểm tra email
    end
    H->>API: Mở liên kết xác minh
    alt Token hết hạn / sai
        API-->>H: Lỗi, cho phép gửi lại (rate limit)
    else Hợp lệ
        API->>DB: status = Chờ duyệt
        API-->>H: Đã xác minh — chờ AMI duyệt (UC-ADM-05)
    end
```

### UC-STU-02 · Đăng nhập / đăng xuất — **[KẾ HOẠCH · Đợt 1]**

- Đăng nhập được khi đã xác minh email, kể cả `Chờ duyệt`; nhưng mọi API dữ liệu cá nhân trả lỗi "chưa được duyệt/liên kết" cho tới khi `Đã duyệt` (`BR-06`). Tài khoản bị khóa: từ chối đăng nhập, vô hiệu token.

### UC-STU-03 · Xem hồ sơ & tiến độ — **[KẾ HOẠCH · Đợt 3–4]**

- Chỉ đọc; chỉ dữ liệu của hồ sơ đã liên kết (UC-SYS-08). Tiến độ hiển thị rõ là **do giáo viên ghi nhận**, không phải dữ liệu DAT chính thức.

### UC-STU-04 · Xem ca trống & đặt ca — **[KẾ HOẠCH · Đợt 2]**

```mermaid
sequenceDiagram
    autonumber
    actor H as Học viên
    participant API as API /v1 (token)
    participant DB as lesson_slots / bookings
    participant N as UC-SYS-03

    H->>API: GET ca còn chỗ
    API->>API: Kiểm tra tài khoản Đã duyệt + liên kết (BR-06)
    API->>DB: Ca CÔNG BỐ, tương lai, của GV thuộc TRƯỜNG đang ghi danh (BR-10)<br/>khớp hạng ghi danh, còn chỗ
    API-->>H: Danh sách ca (giờ, địa điểm, loại buổi, GV, chỗ còn)
    H->>API: POST đặt ca X (Idempotency-Key)
    API->>DB: BEGIN, khóa dòng ca X (SELECT ... FOR UPDATE)
    API->>API: Kiểm tra: còn chỗ? chưa đặt ca X? còn định mức buổi của gói? (OPEN-5: công nợ?)
    alt Vi phạm
        API->>DB: ROLLBACK
        API-->>H: 409/422 kèm lý do
    else Hợp lệ
        API->>DB: booking(status=Chờ GV xác nhận), giảm chỗ còn (nếu giữ chỗ — OPEN-3)
        API->>DB: COMMIT
        API->>N: báo GV có lượt đặt mới
        API-->>H: 201 booking
    end
```

- **Quy tắc:** `BR-10`, `BR-17` (không vượt sức chứa, không đặt trùng; hai người tranh chỗ cuối → chỉ một thành công).
- **Chưa chốt:** chọn tự do mọi GV của trường hay chỉ GV được phân công (`OPEN-2`); lượt chờ xác nhận có giữ chỗ và hết hạn sau bao lâu (`OPEN-3`).

### UC-STU-05 · Hủy lượt đặt — **[KẾ HOẠCH · Đợt 2]**

- Cho phép khi trước **hạn hủy của ca** (GV khai). Quá hạn: từ chối. Hủy sau khi GV đã xác nhận có được không: chốt ở đợt 0.
- Kết quả: booking `HV hủy`, trả chỗ, báo GV.

### UC-STU-06 · Xem học phí & công nợ — **[KẾ HOẠCH · Đợt 3]**

- Phải thu, lịch đợt, các khoản đã thu, phí phát sinh, công nợ — chỉ của chính mình.

### UC-STU-07 · Xem lịch thi, kết quả, GPLX — **[KẾ HOẠCH · Đợt 4]**

### UC-STU-08 · Xem thông báo — **[KẾ HOẠCH · Đợt 2]**

- Danh sách thông báo lưu trong hệ thống, đánh dấu đã đọc trên app. Push (khi app ra mắt): UC-SYS-09.

---

## 8. Use case — Giáo viên (`ACT-TEACHER`)

> Giáo viên dùng **app giáo viên**; mọi use case `UC-TEA-*` là màn hình app gọi API `/v1` bằng token giáo viên. Không có giao diện web cho giáo viên.

### UC-TEA-01 · Tự đăng ký, chọn trường — **[KẾ HOẠCH · Đợt 1]**

- Trên app giáo viên: nhập thông tin, **chọn một trường đối tác**, hạng dạy → `Chờ duyệt` → UC-ADM-06. Trong lúc chờ duyệt, app chỉ hiện màn hình trạng thái hồ sơ.

### UC-TEA-02 · Đăng nhập app giáo viên — **[KẾ HOẠCH · Đợt 1]**

- Đăng nhập trên app, nhận token loại giáo viên (tách biệt phiên admin web và token học viên, `BR-25`); chỉ tài khoản `Hoạt động` dùng được chức năng. Tài khoản bị khóa: thu hồi mọi token, xóa token thiết bị.
- Sau đăng nhập, app đăng ký token thiết bị (UC-SYS-09).

### UC-TEA-03 · Tạo / sửa / xóa ca — **[KẾ HOẠCH · Đợt 2]**

```mermaid
flowchart TD
    S([GV mở lịch của tôi]) --> A{"Thao tác?"}
    A -->|Tạo| C1["Nhập: thời gian, địa điểm, loại buổi,<br/>sức chứa, hạn hủy"]
    C1 --> C2{"Trùng giờ với ca khác<br/>CỦA CHÍNH GV trong AMI?"}
    C2 -->|có| CE["Từ chối: trùng lịch"]
    C2 -->|không| C3["Lưu → ca CÔNG BỐ NGAY (BR-11)"]
    A -->|Sửa / Xóa| U1{"Ca có lượt đặt còn hiệu lực?"}
    U1 -->|không| U2["Sửa / xóa ngay"]
    U1 -->|có| U3{"Trong hạn chót được phép sửa?<br/>(OPEN-4)"}
    U3 -->|không| UE["Từ chối / cần admin duyệt (OPEN-4)"]
    U3 -->|có| U4["BEGIN: sửa/xóa ca<br/>+ UC-SYS-05 hủy mọi lượt liên quan<br/>+ ghi lịch sử"]
    U4 --> U5["COMMIT → thông báo HV đặt lại"]
```

- AMI chỉ chặn trùng **trong dữ liệu của mình**; GV tự chịu trách nhiệm không trùng lịch ngoài hệ thống. Xe/sân tập là tài nguyên của trường (chưa quản lý tài nguyên trong MVP trừ khi đợt 0 chốt khác).

### UC-TEA-04 · Xác nhận / từ chối lượt đặt — **[KẾ HOẠCH · Đợt 2]**

- `Chờ GV xác nhận → Xác nhận` hoặc `→ GV hủy` (kèm lý do). Nếu không giữ chỗ khi chờ, xác nhận phải kiểm tra lại sức chứa trong transaction (`OPEN-3`).

### UC-TEA-05 · Điểm danh & ghi tiến độ — **[KẾ HOẠCH · Đợt 3]**

```mermaid
sequenceDiagram
    autonumber
    actor T as Giáo viên
    participant W as App GV (qua API)
    participant DB as bookings / attendance_progress

    T->>W: Mở buổi đã đến giờ (chỉ buổi mình phụ trách)
    alt Buổi chưa diễn ra
        W-->>T: Không cho ghi hoàn tất (BR-18)
    else Đã diễn ra
        T->>W: Có mặt / Vắng, giờ học, km, nhận xét
        W->>DB: booking → Hoàn tất hoặc Vắng mặt
        W->>DB: thêm bản ghi tiến độ (phiên bản mới, không ghi đè)
    end
    opt Sửa lại sau đó
        T->>W: Chỉnh tiến độ
        W->>DB: lưu phiên bản mới + người sửa + thời điểm
    end
```

- Vắng mặt nhiều lần (khóa đặt lịch, phí): `OPEN-8`. Webhook DAT: ngoài MVP.

### UC-TEA-06 · Xem lịch dạy — **[KẾ HOẠCH · Đợt 2]**

- Lịch các ca của tôi kèm lượt đặt theo trạng thái (theo ngày/tuần trên app).

### UC-TEA-07 · Xem thông báo — **[KẾ HOẠCH · Đợt 2]**

- Danh sách thông báo của giáo viên (lượt đặt mới, học viên hủy, ca bị ảnh hưởng, tài khoản được duyệt/khóa), đánh dấu đã đọc. Push (khi app ra mắt): UC-SYS-09.

---

## 9. Máy trạng thái

### ST-LEAD · Lead — **[ĐÃ LÀM]** (`App\Enums\LeadStatus`)

```mermaid
stateDiagram-v2
    [*] --> New : tạo lead (API / admin)
    state "Mới (new)" as New
    state "Đang tư vấn (consulting)" as Consulting
    state "Hẹn gặp (appointment)" as Appointment
    state "Đã chốt (won)" as Won
    state "Thất bại (lost)" as Lost
    state "Đã chuyển hồ sơ (khóa)" as Converted

    New --> Consulting
    Consulting --> Appointment : bắt buộc appointment_at
    Appointment --> Consulting
    Consulting --> Won
    Appointment --> Won
    New --> Lost : bắt buộc lost_reason
    Consulting --> Lost : bắt buộc lost_reason
    Appointment --> Lost : bắt buộc lost_reason
    Lost --> Consulting : mở lại
    Won --> Converted : UC-ADM-03
    Converted --> [*]
```

> **Hiện trạng mã nguồn:** `LeadController@update` cho phép chuyển giữa **mọi** trạng thái (kể cả lùi) miễn chưa chuyển hồ sơ; biểu đồ trên là luồng nghiệp vụ chuẩn. `Converted` không phải giá trị enum mà là điều kiện `isConverted()` (có `students.lead_id`). Muốn ép đúng chiều chuyển → cần quyết định của người dùng.

### ST-STUDENT · Hồ sơ học viên — **[ĐÃ LÀM: chỉ `new`]**, **[KẾ HOẠCH · Đợt 1]**

```mermaid
stateDiagram-v2
    [*] --> New
    state "Mới" as New
    state "Chờ đủ giấy tờ" as WaitDocs
    state "Đã ghi danh khóa" as Enrolled
    state "Đang học" as Studying
    state "Bảo lưu" as Paused
    state "Hoàn thành khóa" as Completed
    state "Chờ thi" as WaitExam
    state "Đang thi" as Examining
    state "Đỗ" as Passed
    state "Chờ cấp bằng" as WaitLicense
    state "Đã giao bằng" as Delivered
    state "Hủy / Bỏ học" as Dropped

    New --> WaitDocs
    WaitDocs --> Enrolled : giấy tờ đủ (hoặc ngoại lệ)
    Enrolled --> Studying
    Studying --> Paused
    Paused --> Studying
    Studying --> Completed : trường xác nhận hoàn thành (BR-12)
    Completed --> WaitExam
    WaitExam --> Examining : trường đăng ký sát hạch
    Examining --> Examining : trượt phần, thi lại
    Examining --> Passed : đỗ tất cả phần
    Passed --> WaitLicense
    WaitLicense --> Delivered
    Delivered --> [*]

    New --> Dropped
    WaitDocs --> Dropped
    Enrolled --> Dropped
    Studying --> Dropped
    Paused --> Dropped
    Dropped --> [*]

    note right of Studying
        Chuyển trường: kết thúc ghi danh cũ,
        tạo ghi danh mới, hồ sơ giữ nguyên
        (xem ST-ENROLL)
    end note
    note left of Dropped
        Bắt buộc lý do + xử lý công nợ (OPEN-8)
    end note
```

- Mọi mũi tên có điều kiện chặn (thiếu giấy tờ, còn nợ, chưa hoàn thành khóa) đều qua UC-SYS-07: **cảnh báo + ngoại lệ có lý do** (`BR-15`).

### ST-ACCOUNT · Tài khoản học viên — **[KẾ HOẠCH · Đợt 1]**

```mermaid
stateDiagram-v2
    state "Chưa xác minh email" as Unverified
    state "Chờ duyệt" as Pending
    state "Đã duyệt & liên kết" as Active
    state "Bị khóa" as Locked
    [*] --> Unverified : HV tự đăng ký
    [*] --> Active : admin tạo cho hồ sơ có sẵn
    Unverified --> Pending : xác minh email
    Pending --> Active : admin duyệt + liên kết hồ sơ
    Pending --> Locked : admin từ chối
    Active --> Pending : admin gỡ liên kết (ghi lịch sử)
    Active --> Locked : admin khóa
    Locked --> Active : admin mở khóa
```

### ST-TEACHER · Tài khoản giáo viên — **[KẾ HOẠCH · Đợt 1]**

```mermaid
stateDiagram-v2
    state "Chờ duyệt" as Pending
    state "Hoạt động" as Active
    state "Từ chối" as Rejected
    state "Bị khóa (nghỉ / chuyển trường)" as Locked
    [*] --> Pending : tự đăng ký, chọn trường
    Pending --> Active : trường xác minh + admin duyệt
    Pending --> Rejected : không xác minh được
    Active --> Locked : nghỉ / chuyển trường → hủy ca tương lai
    Locked --> Active : admin mở lại (cùng trường)
```

### ST-ENROLL · Ghi danh khóa — **[KẾ HOẠCH · Đợt 1]**

```mermaid
stateDiagram-v2
    state "Hiệu lực" as Active
    state "Bảo lưu" as Paused
    state "Hoàn thành" as Done
    state "Đã chuyển trường" as Transferred
    state "Hủy" as Cancelled
    [*] --> Active : ghi danh (≤1 hiệu lực / hạng, BR-09)
    Active --> Paused
    Paused --> Active
    Active --> Done : trường xác nhận hoàn thành
    Active --> Transferred : tạo ghi danh mới ở trường khác
    Paused --> Transferred
    Active --> Cancelled
    Paused --> Cancelled
```

### ST-SLOT · Ca học — **[KẾ HOẠCH · Đợt 2]**

```mermaid
stateDiagram-v2
    state "Công bố" as Published
    state "Đầy chỗ" as Full
    state "Đã diễn ra" as Past
    state "Đã xóa / hủy" as Cancelled
    [*] --> Published : GV lưu ca (công bố ngay)
    Published --> Full : hết chỗ
    Full --> Published : có lượt hủy
    Published --> Past : qua giờ kết thúc
    Full --> Past : qua giờ kết thúc
    Published --> Cancelled : GV xóa → UC-SYS-05
    Full --> Cancelled : GV xóa → UC-SYS-05
```

### ST-BOOKING · Lượt đặt — **[KẾ HOẠCH · Đợt 2]**

```mermaid
stateDiagram-v2
    state "Chờ GV xác nhận" as Pending
    state "Xác nhận" as Confirmed
    state "HV hủy" as StudentCancelled
    state "GV hủy" as TeacherCancelled
    state "Hết hạn chờ" as Expired
    state "Hoàn tất" as Completed
    state "Vắng mặt" as NoShow
    [*] --> Pending : HV đặt
    Pending --> Confirmed : GV xác nhận
    Pending --> TeacherCancelled : GV từ chối / ca đổi
    Pending --> StudentCancelled : HV hủy (trước hạn hủy)
    Pending --> Expired : quá hạn chờ (OPEN-3)
    Confirmed --> StudentCancelled : HV hủy trước hạn (cần chốt ở đợt 0)
    Confirmed --> TeacherCancelled : ca sửa / xóa
    Confirmed --> Completed : GV điểm danh có mặt
    Confirmed --> NoShow : GV điểm danh vắng
    StudentCancelled --> [*]
    TeacherCancelled --> [*]
    Expired --> [*]
    Completed --> [*]
    NoShow --> [*]
```

### ST-DOC · Giấy tờ hồ sơ — **[KẾ HOẠCH · Đợt 1]**

```mermaid
stateDiagram-v2
    state "Thiếu" as Missing
    state "Đủ" as Valid
    state "Hết hạn" as Expired
    [*] --> Missing
    Missing --> Valid : tải lên / admin xác nhận
    Valid --> Expired : quá ngày hết hạn (vd. giấy khám sức khỏe)
    Expired --> Valid : bổ sung bản mới
```

### ST-EXAM-PART · Phần thi trong một lần thi — **[KẾ HOẠCH · Đợt 4]**

```mermaid
stateDiagram-v2
    state "Chờ thi" as Waiting
    state "Đỗ" as Passed
    state "Trượt" as Failed
    state "Vắng" as Absent
    state "Bảo lưu hết hạn" as Expired
    [*] --> Waiting
    Waiting --> Passed
    Waiting --> Failed
    Waiting --> Absent
    Failed --> Waiting : đăng ký thi lại phần này + phí thi lại
    Absent --> Waiting : đăng ký lại
    Passed --> Expired : quá thời hạn bảo lưu theo quy định
    Passed --> [*]
```

- Phần thi: lý thuyết, mô phỏng, sa hình, đường trường (tùy hạng). Kết quả lưu theo **từng phần × từng lần thi**.

### ST-LICENSE · GPLX — **[KẾ HOẠCH · Đợt 4]**

```mermaid
stateDiagram-v2
    state "Đỗ" as Passed
    state "Chờ cấp" as Waiting
    state "Trường đã nhận bằng" as AtSchool
    state "Đã giao học viên" as Delivered
    [*] --> Passed
    Passed --> Waiting
    Waiting --> AtSchool
    AtSchool --> Delivered : ghi người giao, ngày, hình thức
    Delivered --> [*]
    note right of AtSchool
        Đỗ nhưng còn nợ: có giữ bằng không? (OPEN-8)
    end note
```

---

## 10. Mô hình dữ liệu khái niệm

> Tên thực thể là **khái niệm**. `[có]` = bảng đã tồn tại; còn lại là kế hoạch. Khảo sát migration trước khi tạo bảng.

```mermaid
erDiagram
    ADMIN_USERS ||--o{ LEADS : "phụ trách [có]"
    LEADS ||--o{ LEAD_ACTIVITIES : "nhật ký [có]"
    LEADS |o--o| STUDENTS : "chuyển thành [có]"
    STUDENTS ||--o{ STUDENT_DOCUMENTS : "giấy tờ"
    STUDENTS |o--o| STUDENT_ACCOUNTS : "liên kết"
    STUDENTS ||--o{ STATUS_HISTORY : "lịch sử trạng thái"
    STUDENTS ||--o{ ENROLLMENTS : "ghi danh"
    SCHOOLS ||--o{ ENROLLMENTS : "tại trường"
    LICENSE_CLASSES ||--o{ ENROLLMENTS : "hạng [có]"
    COURSE_PACKAGES ||--o{ ENROLLMENTS : "gói AMI bán [có]"
    SCHOOLS ||--o{ TEACHERS : "giáo viên thuộc"
    TEACHERS ||--o{ LESSON_SLOTS : "khai ca"
    LESSON_SLOTS ||--o{ BOOKINGS : "lượt đặt"
    STUDENTS ||--o{ BOOKINGS : "đặt"
    BOOKINGS ||--o{ ATTENDANCE_PROGRESS : "điểm danh / tiến độ"
    ENROLLMENTS ||--o| COURSE_COMPLETIONS : "trường xác nhận"
    ENROLLMENTS ||--o| FEE_PLANS : "học phí"
    FEE_PLANS ||--o{ INSTALLMENTS : "đợt"
    FEE_PLANS ||--o{ PAYMENTS : "khoản thu / điều chỉnh"
    ENROLLMENTS ||--o{ SCHOOL_PAYABLES : "phải trả trường"
    SCHOOLS ||--o{ EXAM_SCHEDULES : "kỳ thi [có]"
    EXAM_SCHEDULES ||--o{ EXAM_REGISTRATIONS : "dự thi"
    ENROLLMENTS ||--o{ EXAM_REGISTRATIONS : "của ghi danh"
    EXAM_REGISTRATIONS ||--o{ EXAM_RESULTS : "theo phần thi"
    ENROLLMENTS ||--o| LICENSE_DELIVERIES : "GPLX"
    STUDENTS ||--o{ NOTIFICATIONS : "nhận"
    TEACHERS ||--o{ NOTIFICATIONS : "nhận"
    STUDENT_ACCOUNTS ||--o{ DEVICE_TOKENS : "thiết bị"
    TEACHERS ||--o{ DEVICE_TOKENS : "thiết bị"
    ADMIN_USERS ||--o{ AUDIT_EVENTS : "thực hiện"

    LEADS {
        bigint id PK
        string phone_normalized "index"
        string email "index"
        string status "LeadStatus"
        bigint assigned_admin_id FK
        datetime appointment_at
        string lost_reason
        string province_code
        string ward_id
    }
    STUDENTS {
        bigint id PK
        bigint lead_id FK "unique, restrict"
        string phone_normalized "index"
        string email "index"
        string status "ST-STUDENT"
        bigint created_by_admin_id FK
    }
    BOOKINGS {
        bigint id PK
        bigint lesson_slot_id FK
        bigint student_id FK
        string status "ST-BOOKING"
        string idempotency_key "unique"
    }
    EXAM_RESULTS {
        bigint id PK
        bigint exam_registration_id FK
        string part "ly_thuyet|mo_phong|sa_hinh|duong_truong"
        int attempt
        string result "ST-EXAM-PART"
    }
```

- `SCHOOLS` dự kiến là `exam_schools` được mở rộng (đổi khái niệm thành "trường đối tác").
- Ràng buộc DB khuyến nghị: unique `(lesson_slot_id, student_id)` cho lượt còn hiệu lực; unique ghi danh hiệu lực theo `(student_id, license_class_id)`; khóa ngoại kỳ thi → trường: **restrict**.

---

## 11. Ma trận quyền (MVP)

Ký hiệu: **C** tạo · **R** đọc · **U** sửa · **D** xóa · **A** duyệt/xác nhận · **own** chỉ của chính mình · — không có quyền.

| Đối tượng | Khách | Học viên | Giáo viên | Admin tư vấn | Admin kế toán | Admin quản trị |
| --- | --- | --- | --- | --- | --- | --- |
| Lead | C (API) | — | — | CRU (theo phân công: đợt 1) | R | CRU |
| Hồ sơ học viên | — | R own | R (HV đã đặt ca mình) | CRU | R | CRU |
| Giấy tờ | — | R own | — | CRU | R | CRU |
| Tài khoản học viên | C (tự đăng ký) | R/U own | — | A, liên kết | — | CRUA, đặt lại MK |
| Tài khoản giáo viên | — | — | C (tự đăng ký), R/U own | R | — | A, khóa |
| Trường đối tác | R (công khai) | R | R | R | R | CRU |
| Ghi danh | — | R own | — | CRU | R | CRU |
| Ca học | — | R (trường mình) | CRUD own | R | — | R |
| Lượt đặt | — | C, R own, hủy own | R, A, hủy (ca mình) | R | — | R |
| Điểm danh/tiến độ | — | R own | CU (buổi mình) | R | — | RU (có lý do) |
| Học phí/thu/công nợ | — | R own | — | R | CRU (điều chỉnh có lý do) | R |
| Kỳ thi/kết quả | R (lịch công khai) | R own | — | R | — | CRU, A ngoại lệ |
| GPLX | — | R own | — | R | — | CRU |
| Báo cáo GV theo trường | — | — | — | — | — | R/xuất (OPEN-7) |
| Tài khoản admin | — | — | — | — | — | CRU |

> Phân vai admin là **đề xuất**; ma trận cuối cùng chốt ở đợt 0. Hiện mọi admin `is_active` có toàn quyền.

---

## 12. Quy tắc nghiệp vụ (BR)

| ID | Quy tắc | Trạng thái |
| --- | --- | --- |
| BR-01 | SĐT luôn được chuẩn hóa (`phone_normalized`) khi lưu lead/hồ sơ; so trùng dùng giá trị chuẩn hóa. | ĐÃ LÀM |
| BR-02 | Nhật ký (lead activities, lịch sử trạng thái, tiến độ, tiền, ngoại lệ) chỉ thêm, **không sửa/xóa**; ghi người thực hiện + thời điểm. | ĐÃ LÀM (lead) / KẾ HOẠCH |
| BR-03 | Chỉ lead `Đã chốt` được chuyển hồ sơ; sau chuyển, trạng thái lead bị khóa; lead không bị xóa. | ĐÃ LÀM |
| BR-04 | Một lead → tối đa một hồ sơ (`students.lead_id` unique); xóa lead đã có hồ sơ bị chặn (restrict). | ĐÃ LÀM |
| BR-05 | Chặn chuyển hồ sơ khi đã có hồ sơ trùng SĐT chuẩn hóa hoặc email. | ĐÃ LÀM |
| BR-06 | Tài khoản học viên chưa duyệt/chưa liên kết **không** xem tiến độ, không đặt lịch, không xem dữ liệu hồ sơ. | KẾ HOẠCH · Đ1 |
| BR-07 | Một tài khoản chỉ liên kết một hồ sơ do admin xác nhận; liên kết/gỡ liên kết có lịch sử. | KẾ HOẠCH · Đ1 |
| BR-08 | Trường đào tạo và nơi thi là **một thực thể**; giáo viên luôn thuộc một trường đối tác. | ĐÃ CHỐT |
| BR-09 | Tối đa một ghi danh hiệu lực cho mỗi (hồ sơ, hạng). | KẾ HOẠCH · Đ1 |
| BR-10 | Học viên chỉ thấy/đặt ca của GV thuộc trường đang ghi danh, trong định mức buổi của gói học. | KẾ HOẠCH · Đ2 |
| BR-11 | Ca công bố ngay khi lưu. Sửa/xóa ca có lượt đặt → hủy các lượt liên quan, báo HV đặt lại; không tự chuyển giờ. | KẾ HOẠCH · Đ2 |
| BR-12 | Điều kiện dự thi dựa trên **xác nhận hoàn thành khóa từ trường**, không dùng tiến độ GV tự khai. | KẾ HOẠCH · Đ4 |
| BR-13 | Thông báo/email chỉ gửi **sau khi** transaction dữ liệu commit. | KẾ HOẠCH · Đ2 |
| BR-14 | Job thông báo/nhắc lịch chạy lại không gửi trùng; múi giờ Việt Nam. | KẾ HOẠCH · Đ2 |
| BR-15 | Điều kiện chuyển trạng thái/dự thi là **cảnh báo**; admin được ngoại lệ nếu ghi lý do, lưu người + thời điểm + điều kiện thiếu. | KẾ HOẠCH · Đ1/Đ4 |
| BR-16 | Không sửa/xóa giao dịch gốc; nhập nhầm xử lý bằng bút toán điều chỉnh có lý do. Công nợ = phải thu − thu hợp lệ. | KẾ HOẠCH · Đ3 |
| BR-17 | Không vượt sức chứa, không đặt trùng; tranh chấp chỗ cuối giải bằng transaction + khóa dòng + ràng buộc DB; thao tác ghi API hỗ trợ idempotency. | KẾ HOẠCH · Đ2 |
| BR-18 | Buổi chưa diễn ra không được ghi hoàn tất; sửa tiến độ tạo phiên bản mới. | KẾ HOẠCH · Đ3 |
| BR-19 | Kết quả thi lưu theo phần × lần thi; thi lại chỉ phần trượt, có phí và thời hạn bảo lưu. | KẾ HOẠCH · Đ4 |
| BR-20 | API key ứng dụng không thay thế xác thực người dùng; không cache dùng chung dữ liệu cá nhân. | KẾ HOẠCH · Đ1 |
| BR-21 | Không hiển thị lại mật khẩu, không ghi mật khẩu vào log/thông báo. | KẾ HOẠCH · Đ1 |
| BR-22 | Mọi trường tỉnh/phường dùng bộ `assets/data` 34 tỉnh qua `VietnamAddress`; lưu `province_code`, `province`, `ward_id`, `ward_name`, `address_detail`; tên lấy từ bộ dữ liệu, không lấy từ request. | ĐÃ LÀM |
| BR-23 | CCCD/ảnh lưu vùng riêng tư; truy cập theo quyền; có chính sách lưu giữ/xóa theo quy định bảo vệ dữ liệu cá nhân. | KẾ HOẠCH · Đ1 |
| BR-24 | Chia sẻ dữ liệu HV/GV với trường (kể cả báo cáo) chỉ sau khi có thỏa thuận dữ liệu. | CHƯA CHỐT (OPEN-7) |
| BR-25 | Học viên và giáo viên chỉ dùng app; app gọi API `/v1` bằng token tách theo loại tài khoản (học viên/giáo viên); token loại này không gọi được API của loại kia. | KẾ HOẠCH · Đ1 |
| BR-26 | Trước khi app ra mắt chỉ lưu token thiết bị, không gửi push; gửi push khi cờ bật push được mở. Nội dung push không chứa dữ liệu nhạy cảm (số tiền, CCCD, kết quả chi tiết). | KẾ HOẠCH · Đ2/Đ5 |

---

## 13. Câu hỏi mở (không được tự quyết)

| ID | Câu hỏi | Ảnh hưởng use case | Mức |
| --- | --- | --- | --- |
| OPEN-1 | Học viên không có email đăng nhập bằng gì (SĐT + OTP? tài khoản admin cấp)? Có xác minh email khi admin tạo tài khoản? | UC-STU-01/02, UC-ADM-05 | Chặn đợt 1 |
| OPEN-2 | HV chọn tự do GV trong trường hay chỉ GV được phân công? | UC-STU-04 | Chặn đợt 2 |
| OPEN-3 | Lượt chờ xác nhận có giữ chỗ? Hết hạn sau bao lâu? Xác nhận vượt sức chứa xử lý thế nào? | UC-STU-04, UC-TEA-04, ST-BOOKING | Chặn đợt 2 |
| OPEN-4 | Hạn chót GV được sửa/xóa ca đã có người đặt? Cần admin duyệt? Sửa nhỏ có hủy lượt? | UC-TEA-03, UC-SYS-05 | Chặn đợt 2 |
| OPEN-5 | Công nợ có chặn đặt lịch/dự thi? | UC-STU-04, UC-ADM-12, đường găng | Cao |
| OPEN-6 | Admin đặt mật khẩu hay gửi liên kết đặt mật khẩu một lần? | UC-ADM-05 | Cao |
| OPEN-7 | Thỏa thuận dữ liệu với trường; quy trình trường xác minh GV. | UC-ADM-06, UC-ADM-14 | Cao |
| OPEN-8 | Vắng mặt nhiều lần; đỗ nhưng còn nợ; bảo lưu/bỏ học/chuyển trường và công nợ. | UC-TEA-05, ST-STUDENT, ST-LICENSE | Trung bình |
| OPEN-9 | App: công nghệ (native/đa nền tảng), ai làm app, tài khoản App Store/Google Play, dịch vụ push, phiên bản tối thiểu, bắt cập nhật; một app hai vai trò hay hai app riêng. | UC-STU-*, UC-TEA-*, UC-SYS-09 | Chặn đợt 1 |

Các mục khác cần xác nhận ở đợt 0: HV tự hủy sau khi GV đã xác nhận; định mức/loại buổi và cách tính DAT; điều kiện dự thi theo hạng/trường; chứng từ thu; ai xác nhận giao GPLX; mốc giờ nhắc lịch; nhà cung cấp email.

---

## 14. Truy vết: use case → đợt → hiện trạng mã nguồn

| Use case | Đợt | Mã nguồn hiện có (10/12/2026) |
| --- | --- | --- |
| UC-GST-01 | — | `routes/api.php` `POST /v1/leads` → `Api\LeadController@store` |
| UC-GST-02 | — | `routes/api.php` (site, license-classes, courses, question-sets, exam-schedules) |
| UC-ADM-01, 02, 03 | Đã làm | `routes/admin-operations.php` `admin.leads.*`; `Admin\LeadController`; `App\Enums\LeadStatus`; `App\Models\{Lead, LeadActivity, Student}`; `tests/Feature/LeadPipelineTest.php` |
| UC-ADM-04 | 1 | `admin.students.index` → `Admin\StudentController@index` (chỉ danh sách) |
| UC-ADM-07 | 1, 4 | `App\Models\ExamSchool`, `ExamSchoolImportController`, migration `create_exam_schools_table` |
| UC-ADM-12 (lịch thi) | 4 | `App\Models\ExamSchedule` (`license_classes` JSON, FK cascade — cần đổi) |
| UC-ADM-15 | 1 | `routes/admin-auth.php` `admin.users.*`, `EnsureAdminActive` |
| BR-22 | Đã làm | `App\Support\VietnamAddress`, `App\Models\Concerns\HasAddress`, `admin.partials.address-fields`, `admin.address.wards` |
| Còn lại (UC-SYS-03..09, UC-ADM-05/06/08..14/16, UC-STU-*, UC-TEA-*) | 1–4 | Chưa có |

---

## 15. Lịch sử thay đổi

| Ngày | Nội dung |
| --- | --- |
| 10/12/2026 | Tạo tài liệu từ kế hoạch 09/12/2026 và đối chiếu mã nguồn (lead pipeline, hồ sơ tối thiểu, địa chỉ 34 tỉnh). |
| 10/12/2026 | Đổi kênh: học viên và giáo viên dùng app (MVP xây cả hai), bỏ web giáo viên. Thêm UC-SYS-09 (token thiết bị & push), UC-TEA-07, BR-25, BR-26, OPEN-9. |
