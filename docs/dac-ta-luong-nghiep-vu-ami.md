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
| `FN-*` | Chức năng trong biểu đồ phân rã (BFD, mục 15): `FN-xx` = nhóm, `FN-xx-yy` = chức năng lá có biểu đồ hoạt động | `FN-01-04` |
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
| `ACT-STUDENT` | Học viên | **App AMI — chế độ học viên** (iOS/Android) qua API `/v1` (`BR-34`) | Token cá nhân loại học viên (đề xuất Sanctum) **[KẾ HOẠCH · Đợt 1]** | Tài khoản **do admin cấp** (không tự đăng ký). Xem/cập nhật hồ sơ của mình, xem tiến độ, đặt ca, xem học phí, thi, GPLX. |
| `ACT-TEACHER` | Giáo viên (thuộc trường đối tác) | **App AMI — chế độ giáo viên** (iOS/Android) qua API `/v1` (`BR-34`) | Token cá nhân loại giáo viên (đề xuất Sanctum) **[KẾ HOẠCH · Đợt 1]** | Tự đăng ký và **đăng nhập được ngay**; sau khi admin duyệt mới được khai ca, xác nhận lượt đặt, điểm danh/tiến độ, tạo lịch thi cho học viên của trường mình (`BR-30`). |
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
        subgraph APPAMI["App AMI (một app iOS / Android, BR-34)"]
            STUAPP["Chế độ học viên"]
            TEAAPP["Chế độ giáo viên"]
        end
        CORE[("CSDL nghiệp vụ<br/>+ nhật ký bất biến")]
        JOBS["Queue / Scheduler<br/>email, nhắc lịch"]
    end

    MAIL["Nhà cung cấp email"]
    PUSH["Push tới app AMI<br/>(bật khi app ra mắt)"]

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

**Ranh giới MVP:** có admin web, **một app AMI** (iOS/Android) với hai chế độ **học viên** và **giáo viên** (`BR-34`, đã chốt `OPEN-9`), và API `/v1`; lưu token thiết bị cho push (chỉ bật gửi khi app ra mắt). **Ngoài MVP:** web cho học viên/giáo viên, webhook/DAT, nhập Excel hàng loạt, Zalo/SMS, ngân hàng, hoàn tiền/hóa đơn, tài khoản trường đối tác, nhiều trung tâm.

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
        H3["Admin tạo tài khoản app<br/>(khi chuyển lead hoặc từ hồ sơ)<br/>UC-ADM-05"]
        H6["HV / Admin cập nhật hồ sơ<br/>UC-STU-09 / UC-ADM-04"]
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
        T1["Admin / GV tạo lịch thi cho HV<br/>+ cảnh báo điều kiện<br/>UC-ADM-12 / UC-TEA-08"]
        T1N["Báo HV lịch thi<br/>+ nhắc khi gần ngày thi<br/>UC-SYS-04"]
        T2["Nhập kết quả từng phần"]
        T3{"Đỗ tất cả phần?"}
        T4["Thi lại phần trượt"]
        T5["Theo dõi GPLX → giao bằng<br/>UC-ADM-13"]
    end

    A1 --> L1 --> L2
    L2 -->|thất bại| L3
    L2 -->|chốt| L4 --> H1 --> H2 --> H4
    H1 --> H3 --> H6
    H4 --> H5
    H4 --> D2
    D1 --> D2 --> D3 --> D4
    D4 -->|lặp theo định mức buổi| D2
    D4 --> D5 --> T1 --> T1N --> T2 --> T3
    T3 -->|không| T4 --> T1
    T3 -->|có| T5
    H5 -. "còn công nợ: CHẶN xếp lịch thi (BR-33)<br/>không chặn đặt ca học" .-> T1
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
        STU02("UC-STU-02 Đăng nhập / đăng xuất")
        STU03("UC-STU-03 Xem hồ sơ & tiến độ")
        STU04("UC-STU-04 Xem ca trống & đặt ca")
        STU05("UC-STU-05 Hủy lượt đặt")
        STU06("UC-STU-06 Xem học phí & công nợ")
        STU07("UC-STU-07 Xem lịch thi, kết quả, GPLX")
        STU08("UC-STU-08 Xem thông báo")
        STU09("UC-STU-09 Cập nhật hồ sơ của tôi")
        STU10("UC-STU-10 Đánh giá buổi học")
        STU11("UC-STU-11 Xem hồ sơ & đánh giá GV")
    end
    subgraph UCT["Giáo viên"]
        TEA01("UC-TEA-01 Tự đăng ký, chọn trường")
        TEA02("UC-TEA-02 Đăng nhập chế độ GV (cả khi chờ duyệt)")
        TEA03("UC-TEA-03 Tạo / sửa / xóa ca")
        TEA04("UC-TEA-04 Xác nhận / từ chối lượt đặt")
        TEA05("UC-TEA-05 Điểm danh & ghi tiến độ")
        TEA06("UC-TEA-06 Xem lịch dạy")
        TEA07("UC-TEA-07 Xem thông báo")
        TEA08("UC-TEA-08 Tạo lịch thi cho HV")
        TEA09("UC-TEA-09 Xem đánh giá của tôi")
    end
    subgraph UCA["Admin"]
        ADM01("UC-ADM-01 Tạo lead")
        ADM02("UC-ADM-02 Xử lý & chăm sóc lead")
        ADM03("UC-ADM-03 Chuyển lead → hồ sơ")
        ADM04("UC-ADM-04 Quản lý & cập nhật hồ sơ, giấy tờ")
        ADM05("UC-ADM-05 Tài khoản HV: tạo từ lead / hồ sơ, đặt lại MK, khóa")
        ADM06("UC-ADM-06 Duyệt / khóa giáo viên")
        ADM07("UC-ADM-07 Danh mục trường đối tác")
        ADM08("UC-ADM-08 Ghi danh khóa tại trường")
        ADM09("UC-ADM-09 Chuyển trạng thái hồ sơ + ngoại lệ")
        ADM10("UC-ADM-10 Học phí, thu, điều chỉnh, công nợ")
        ADM11("UC-ADM-11 Nhập xác nhận hoàn thành khóa")
        ADM12("UC-ADM-12 Kỳ thi, lịch thi HV, điều kiện, kết quả")
        ADM13("UC-ADM-13 Theo dõi & giao GPLX")
        ADM14("UC-ADM-14 Báo cáo hoạt động GV theo trường")
        ADM15("UC-ADM-15 Quản lý tài khoản & vai trò admin")
        ADM16("UC-ADM-16 Theo dõi lịch, điều chỉnh tiến độ")
        ADM17("UC-ADM-17 Theo dõi & kiểm duyệt đánh giá buổi học")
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
    STU --- STU02 & STU03 & STU04 & STU05 & STU06 & STU07 & STU08 & STU09
    STU --- STU10 & STU11
    TEA --- TEA01 & TEA02 & TEA03 & TEA04 & TEA05 & TEA06 & TEA07 & TEA08 & TEA09
    ADM --- ADM01 & ADM02 & ADM03 & ADM04 & ADM05 & ADM06 & ADM07 & ADM08
    ADM --- ADM09 & ADM10 & ADM11 & ADM12 & ADM13 & ADM14 & ADM15 & ADM16 & ADM17
    SYS --- SYS01 & SYS02 & SYS03 & SYS04 & SYS05 & SYS06 & SYS07 & SYS08 & SYS09

    GST01 -.->|include| SYS01
    ADM03 -.->|include| SYS01
    ADM03 -.->|extend: tạo tài khoản app| ADM05
    STU09 -.->|include| SYS08
    TEA03 -.->|extend khi ca có lượt đặt| SYS05
    SYS05 -.->|include| SYS03
    SYS03 -.->|extend khi bật push| SYS09
    STU04 -.->|include| SYS08
    ADM12 -.->|include| SYS07
    TEA08 -.->|include| SYS07
    TEA08 -.->|include| SYS08
    ADM12 -.->|include| SYS03
    TEA08 -.->|include| SYS03
    SYS04 -.->|nhắc trước ngày thi| STU08
    ADM10 -.->|include| SYS06
    TEA05 -.->|"extend: có mặt → mời đánh giá"| STU10
    STU10 -.->|include| SYS08
    STU04 -.->|"extend: xem GV trước khi chọn"| STU11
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
- Mở rộng (đợt 1–4): `status_history` của hồ sơ, `audit_events` cho tạo/khóa tài khoản, đặt lại mật khẩu, lịch sử cập nhật hồ sơ (`profile_changes`), điều chỉnh tiền, ngoại lệ dự thi, sửa tiến độ.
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

### UC-SYS-04 · Nhắc lịch học / thi — **[KẾ HOẠCH · Đợt 2: lịch học + hạ tầng nhắc]**, **[KẾ HOẠCH · Đợt 4: nhắc lịch thi]**

- Scheduler chạy định kỳ theo **múi giờ `Asia/Ho_Chi_Minh`**, chọn lượt đặt `Xác nhận` / lịch thi của học viên (`ST-EXAM-REG` = `Đã xếp lịch`) sắp diễn ra trong cửa sổ nhắc, tạo thông báo qua UC-SYS-03.
- Mỗi (lượt đặt hoặc lịch thi, mốc nhắc) chỉ gửi một lần (`BR-14`). Thời điểm nhắc cụ thể: chốt ở đợt 0.

**Nhắc lịch thi cho học viên** (`BR-28`):

```mermaid
sequenceDiagram
    autonumber
    participant CR as Admin / GV (UC-ADM-12, UC-TEA-08)
    participant DB as exam_registrations + exam_reminders
    participant SCH as Scheduler (Asia/Ho_Chi_Minh)
    participant N as UC-SYS-03 Thông báo
    actor S as Học viên (app + email)

    CR->>DB: Tạo / đổi ngày / hủy lịch thi của HV (COMMIT)
    DB-->>N: Sau commit: báo ngay "đã có / đã đổi / đã hủy lịch thi"
    N-->>S: Thông báo trong app + email (+ push khi bật)
    loop Mỗi lần chạy (vd. mỗi 15 phút)
        SCH->>DB: Tìm lịch thi "Đã xếp lịch" chạm mốc nhắc<br/>(mặc định D-7, D-3, D-1 lúc 08:00 — cấu hình được)
        alt Chưa có bản ghi (lịch thi, mốc) trong exam_reminders
            SCH->>DB: Ghi (lịch thi, mốc) — unique, chống gửi trùng
            SCH->>N: Tạo thông báo nhắc: ngày giờ, địa điểm, giấy tờ cần mang
            N-->>S: Nhắc gần ngày thi
        else Đã gửi mốc này / lịch đã hủy / đã qua ngày thi
            SCH->>SCH: Bỏ qua
        end
    end
```

- Đổi ngày thi: các mốc nhắc **tính lại theo ngày mới**; mốc đã gửi cho ngày cũ không chặn mốc của ngày mới (khóa chống trùng gồm cả ngày thi).
- Lịch thi được tạo khi đã lọt vào trong một mốc (vd. tạo lúc D-2): không gửi bù các mốc đã qua, chỉ gửi thông báo "đã có lịch thi" và các mốc còn lại.
- Nội dung nhắc không chứa dữ liệu nhạy cảm (`BR-26`); GV tạo lịch thi cũng nhận thông báo khi admin đổi/hủy lịch đó.

### UC-SYS-05 · Hủy lượt đặt khi ca bị sửa / xóa — **[KẾ HOẠCH · Đợt 2]**

- Trong **cùng transaction** với việc sửa/xóa ca: mọi lượt đặt còn hiệu lực (`Chờ xác nhận`, `Xác nhận`) chuyển `GV hủy`, ghi lịch sử, tạo thông báo yêu cầu học viên đặt lại.
- **Không** tự chuyển học viên sang giờ mới (`BR-11`). Lượt nào bị ảnh hưởng khi chỉ sửa nhỏ (ví dụ đổi ghi chú): `OPEN-4`.

### UC-SYS-06 · Tính công nợ — **[KẾ HOẠCH · Đợt 3]**

- `Công nợ = Σ số phải thu (học phí theo hồ sơ + phí phát sinh) − Σ khoản thu hợp lệ`.
- Khoản thu đã bị điều chỉnh/đảo không bị xóa; tính bằng bút toán điều chỉnh (`BR-16`). Song song theo dõi **số phải trả trường** theo từng ghi danh (chỉ theo dõi).

### UC-SYS-07 · Kiểm tra & chụp điều kiện — **[KẾ HOẠCH · Đợt 1 (hồ sơ), Đợt 4 (dự thi)]**

```mermaid
flowchart TD
    S([Yêu cầu chuyển trạng thái / ghi nhận dự thi]) --> C{"Kiểm tra điều kiện<br/>giấy tờ đủ & còn hạn?<br/>trường đã xác nhận hoàn thành khóa?<br/>(công nợ khi xếp lịch thi: chặn cứng, BR-33)"}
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
- **Trừ công nợ khi xếp lịch thi** (`BR-33`, đã chốt `OPEN-5`): còn nợ là **chặn cứng**, không thuộc danh sách cảnh báo và không duyệt ngoại lệ được. Kiểm tra trước các điều kiện cảnh báo.

### UC-SYS-08 · Kiểm soát truy cập theo chủ sở hữu — **[KẾ HOẠCH · Đợt 1]**

- Mọi API cá nhân lọc theo `student_id` của **tài khoản đang `Hoạt động`** (tài khoản luôn gắn đúng một hồ sơ từ lúc admin tạo); tài khoản A không bao giờ đọc được dữ liệu hồ sơ B (trả 404, không lộ sự tồn tại).
- Giáo viên chỉ thấy ca/lượt đặt/buổi học của chính mình. Token học viên không gọi được API giáo viên và ngược lại (`BR-25`).
- Giáo viên chưa `Hoạt động` (chờ duyệt, bị từ chối) vẫn có token, nhưng mọi API nghiệp vụ (ca học, lượt đặt, điểm danh, lịch thi, dữ liệu học viên) trả **403** mã `teacher_not_approved` (`BR-30`); kiểm tra ở server, không chỉ ẩn nút trên app.
- API key ứng dụng (`VerifyApiKey`, hiện có) **không thay thế** xác thực người dùng (`BR-20`). Không bật cache dùng chung cho dữ liệu cá nhân.

### UC-SYS-09 · Token thiết bị & gửi push — **[KẾ HOẠCH · Đợt 2: lưu token]**, **[KẾ HOẠCH · Đợt 5: bật gửi khi app ra mắt]**

```mermaid
sequenceDiagram
    autonumber
    participant APP as App AMI (chế độ HV / GV)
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
    D --> AC{"Admin tích<br/>'Tạo tài khoản app'?"}
    AC -->|không| L
    AC -->|có| AC1{"SĐT chuẩn hóa / email (định danh đăng nhập, BR-31)<br/>đã có tài khoản học viên?"}
    AC1 -->|có| E4["Lỗi: SĐT hoặc email đã dùng cho tài khoản khác — rollback"]
    AC1 -->|không| AC2["Tạo student_accounts: student_id = hồ sơ mới,<br/>mật khẩu đầu tiên do admin đặt (BR-21), status = Hoạt động<br/>(UC-ADM-05)"]
    AC2 --> L
    L["Ghi lead_activities.converted 'Tạo hồ sơ học viên #id'"]
    L --> K["COMMIT"]
    K --> OK(["Lead bị khóa trạng thái; lead KHÔNG bị xóa"])
    D -.->|"vi phạm unique students.lead_id<br/>(bấm 2 lần đồng thời)"| E2
```

- **Quy tắc:** `BR-03`, `BR-04`, `BR-05`, `BR-06`. Hồ sơ mới chỉ có thông tin liên hệ + trạng thái `Mới`.
- **[ĐÃ LÀM]** phần chuyển hồ sơ; **[KẾ HOẠCH · Đợt 1]** tùy chọn "Tạo tài khoản app" trong cùng thao tác (cùng transaction). Không tích thì admin tạo tài khoản sau từ hồ sơ (UC-ADM-05).

### UC-ADM-04 · Quản lý hồ sơ & giấy tờ — **[ĐÃ LÀM: danh sách]**, **[KẾ HOẠCH · Đợt 1: phần còn lại]**

- Tạo hồ sơ trực tiếp (không qua lead) — vẫn kiểm tra trùng SĐT/email.
- Admin **cập nhật mọi thông tin hồ sơ** (kể cả trường học viên không được tự sửa); hồ sơ cũng có thể được học viên tự cập nhật trên app (UC-STU-09). Màn hình hồ sơ hiển thị lịch sử cập nhật: ai sửa (admin/học viên), lúc nào, giá trị trước → sau (`BR-29`).
- Danh mục giấy tờ: CCCD, ảnh, giấy khám sức khỏe (có hạn), GPLX hiện có (nếu nâng hạng). Mỗi giấy tờ: `Đủ` / `Thiếu` / `Hết hạn` (xem `ST-DOC`).
- Tệp CCCD/ảnh lưu **vùng lưu trữ riêng tư**, không trong `public/` (`BR-23`). Dùng control `uploadfile`.

### UC-ADM-05 · Tài khoản học viên — **[KẾ HOẠCH · Đợt 1]**

> **Đã chốt 10/12/2026:** học viên **không tự đăng ký**. Tài khoản app chỉ do admin tạo, từ lead (khi chuyển hồ sơ, UC-ADM-03) hoặc từ hồ sơ đã có. Không còn bước duyệt hay liên kết thủ công.

```mermaid
sequenceDiagram
    autonumber
    actor A as Admin
    actor H as Học viên
    participant SYS as Hệ thống
    participant DB as student_accounts / students

    rect rgba(127,127,127,0.08)
    note over A,DB: Nhánh 1 — Tạo tài khoản (khi chuyển lead → hồ sơ, hoặc từ hồ sơ chưa có tài khoản)
    A->>SYS: Tạo tài khoản cho hồ sơ #S (đăng nhập bằng SĐT chuẩn hóa hoặc email của hồ sơ, BR-31)
    SYS->>SYS: Kiểm tra: hồ sơ chưa có tài khoản, SĐT/email chưa dùng cho tài khoản học viên khác
    SYS->>DB: account(status=Hoạt động, student_id=S) — gắn cố định
    SYS->>DB: audit: người tạo, thời điểm (không lưu mật khẩu rõ)
    A-->>H: Báo SĐT/email đăng nhập + mật khẩu đầu tiên qua kênh riêng (BR-21)
    end

    rect rgba(127,127,127,0.08)
    note over A,DB: Nhánh 2 — Đặt lại mật khẩu
    A->>SYS: Đặt lại mật khẩu cho account
    SYS->>DB: cập nhật hash, vô hiệu phiên/token cũ (theo chính sách)
    SYS->>DB: audit: người thực hiện, thời điểm
    end

    rect rgba(127,127,127,0.08)
    note over A,DB: Nhánh 3 — Khóa / mở khóa
    A->>SYS: Khóa tài khoản (bắt buộc lý do)
    SYS->>DB: status = Bị khóa, thu hồi mọi token, xóa token thiết bị
    A->>SYS: Mở khóa (khi cần)
    end
```

- **Quy tắc:** `BR-06` (chỉ admin tạo tài khoản, không có API đăng ký học viên), `BR-07` (một tài khoản ↔ một hồ sơ, gắn cố định khi tạo), `BR-21`.
- Tạo nhầm hồ sơ: **khóa** tài khoản sai và tạo tài khoản mới cho đúng hồ sơ; không chuyển tài khoản sang hồ sơ khác.
- **Đã chốt:** đăng nhập bằng email hoặc SĐT (`BR-31`).
- **Đã chốt (`OPEN-6`, `BR-21`):** admin đặt mật khẩu đầu tiên khi tạo tài khoản và đặt lại được khi học viên quên; học viên tự đổi mật khẩu trên app sau khi đăng nhập (không bắt buộc đổi ở lần đăng nhập đầu — cần đánh giá lại rủi ro trước phát hành). Không dùng liên kết đặt mật khẩu một lần.
- **Chưa chốt:** học viên tự sửa được những trường nào (`OPEN-1`).

### UC-ADM-06 · Duyệt / khóa giáo viên — **[KẾ HOẠCH · Đợt 1]**

```mermaid
flowchart TD
    S([GV tự đăng ký UC-TEA-01<br/>chọn trường, hạng dạy]) --> P["Tài khoản GV: Chờ duyệt<br/>ĐĂNG NHẬP ĐƯỢC NGAY, chưa tạo lịch học / lịch thi"]
    P --> V["Admin liên hệ TRƯỜNG ĐỐI TÁC xác minh:<br/>GV đang công tác tại trường? được dạy hạng nào?"]
    V --> Q{"Trường xác nhận?"}
    Q -->|không| R["Từ chối (ghi lý do) → báo GV"]
    R --> RS["GV xem lý do trên app,<br/>sửa thông tin và gửi lại"]
    RS --> P
    Q -->|có| OK["Duyệt: GV Hoạt động — mở quyền tạo lịch học, lịch thi<br/>ghi hạng được dạy, người duyệt, thời điểm → báo GV"]
    OK --> U{"GV nghỉ / chuyển trường?"}
    U -->|có| L["Khóa tài khoản"] --> C["Hủy ca tương lai theo UC-SYS-05<br/>(báo học viên đặt lại)"]
```

- Admin có hàng đợi "GV chờ duyệt" (lọc theo trường). Duyệt/từ chối/khóa đều ghi người thực hiện, thời điểm, lý do (`BR-02`) và tạo thông báo cho GV (UC-TEA-07).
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

- **Ngoài MVP:** hóa đơn, hoàn tiền, đối soát ngân hàng, chi trả cho trường. **Đã chốt:** còn công nợ thì chặn xếp lịch thi, không chặn đặt ca học (`BR-33`). **Chưa chốt:** đỗ nhưng còn nợ (`OPEN-8`).

### UC-ADM-11 · Nhập xác nhận hoàn thành khóa từ trường — **[KẾ HOẠCH · Đợt 4]**

- Admin nhập/đối chiếu xác nhận hoàn thành khóa (kèm DAT, kiểm tra kết thúc khóa) **do trường cung cấp**.
- **Quy tắc:** `BR-12` — đây là căn cứ xét dự thi; tiến độ giáo viên tự khai **không thay thế**.

### UC-ADM-12 · Kỳ thi, lịch thi học viên, điều kiện, kết quả — **[ĐÃ LÀM: danh mục kỳ thi công khai]**, **[KẾ HOẠCH · Đợt 4: phần còn lại]**

Hai khái niệm tách biệt:

- **Kỳ thi** (`exam_schedules`, đã có): buổi sát hạch của một trường — trường, ngày giờ, địa điểm, hạng. Hiển thị công khai (UC-GST-02).
- **Lịch thi của học viên** (`exam_registrations`, kế hoạch): một học viên (qua ghi danh) được xếp vào một kỳ thi, kèm các phần thi phải thi trong lần đó. Đây là đối tượng được báo và **nhắc** cho học viên (UC-SYS-04). Trạng thái: `ST-EXAM-REG`.

```mermaid
sequenceDiagram
    autonumber
    actor A as Admin
    actor T as Giáo viên (UC-TEA-08)
    participant SYS as Hệ thống
    participant DB as exam_schedules / registrations / results
    actor S as Trường đối tác (ngoài HT)
    actor HV as Học viên (app)

    S-->>A: Thông báo kỳ thi & danh sách HV trường đăng ký sát hạch
    S-->>T: (GV của trường nắm lịch sát hạch)
    alt Admin tạo
        A->>SYS: Chọn kỳ thi có sẵn hoặc tạo kỳ thi mới (trường, ngày giờ, địa điểm, hạng)
        A->>SYS: Chọn HV (một hoặc nhiều) + phần thi
    else GV tạo
        T->>SYS: Chọn / tạo kỳ thi CỦA TRƯỜNG MÌNH, chọn HV đang ghi danh tại trường (BR-27)
    end
    SYS->>SYS: Chặn trùng: HV đã có lịch thi hiệu lực cùng hạng, cùng phần thi
    SYS->>SYS: Chặn nếu HV còn công nợ > 0 (BR-33) — báo số còn nợ, không duyệt ngoại lệ
    SYS->>SYS: UC-SYS-07: kiểm tra hoàn thành khóa, giấy tờ
    alt Đủ điều kiện
        SYS->>DB: registration "Đã xếp lịch" + snapshot điều kiện + người tạo
    else Thiếu điều kiện, người tạo là Admin
        SYS-->>A: Cảnh báo chi tiết
        A->>SYS: Duyệt ngoại lệ + lý do (hoặc hủy)
        SYS->>DB: registration "Đã xếp lịch" + snapshot + quyết định ngoại lệ
    else Thiếu điều kiện, người tạo là GV
        SYS-->>T: Cảnh báo chi tiết (GV không được duyệt ngoại lệ)
        SYS->>DB: registration "Chờ admin duyệt"
        A->>SYS: Duyệt ngoại lệ + lý do → "Đã xếp lịch", hoặc từ chối → "Đã hủy" (báo GV)
    end
    SYS-->>HV: Sau commit: thông báo có lịch thi (UC-SYS-03)
    SYS-->>HV: Nhắc tự động khi gần ngày thi (UC-SYS-04)
    opt Đổi ngày / hủy trước ngày thi
        A->>SYS: Sửa / hủy lịch thi (bắt buộc lý do) — GV: chỉ lịch do mình tạo, trước ngày thi
        SYS-->>HV: Báo thay đổi, tính lại mốc nhắc
    end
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

- **Người tạo lịch thi:** Admin (mọi học viên) hoặc Giáo viên (UC-TEA-08, chỉ học viên đang ghi danh tại trường của GV — `BR-27`). Lưu `created_by` (loại + id) và nhật ký mọi lần tạo/sửa/hủy (`BR-02`).
- **Ngoại lệ điều kiện** chỉ admin duyệt (`BR-15`). Lịch thi GV tạo khi **đủ** điều kiện có hiệu lực ngay hay vẫn cần admin xác nhận: `OPEN-10`.
- **Thi lại:** sau khi có phần trượt, lịch thi lại là một lịch thi mới (cùng luồng trên) chỉ gồm phần trượt; vẫn được báo và nhắc như lần đầu.
- **Thông báo & nhắc:** khi lịch thi chuyển sang `Đã xếp lịch`, bị đổi hoặc hủy → báo ngay; gần ngày thi → UC-SYS-04 (`BR-28`).
- Admin có màn hình danh sách lịch thi sắp tới (lọc theo trường, kỳ thi, trạng thái, người tạo) và hàng đợi `Chờ admin duyệt`.

### UC-ADM-13 · Theo dõi & giao GPLX — **[KẾ HOẠCH · Đợt 4]**

- Mốc: `Đỗ → Chờ cấp → Trường đã nhận bằng → Đã giao học viên` (người giao, ngày, hình thức). Xem `ST-LICENSE`. Ai xác nhận đã giao: chốt ở đợt 0.

### UC-ADM-14 · Báo cáo hoạt động giáo viên theo trường — **[KẾ HOẠCH · Đợt 3]** · **[CHƯA CHỐT: OPEN-7]**

- Nội dung: ca đã mở, lượt đặt, buổi đã dạy, điểm danh — lọc theo trường. Admin xuất và gửi trường.
- **Chỉ phát hành sau khi thỏa thuận dữ liệu với trường được xác nhận.**

### UC-ADM-15 · Quản lý tài khoản & vai trò admin — **[ĐÃ LÀM: CRUD tài khoản]**, **[KẾ HOẠCH · Đợt 1: vai trò]**

- Hiện có `admin.users.*` và `is_active` (middleware `EnsureAdminActive`). Thêm vai trò trước khi mở chức năng tài chính / ngoại lệ dự thi.

### UC-ADM-16 · Theo dõi lịch & điều chỉnh tiến độ — **[KẾ HOẠCH · Đợt 2–3]**

- Xem lịch tổng của mọi giáo viên; điều chỉnh tiến độ **bắt buộc lý do**, giữ lịch sử (`BR-02`).

### UC-ADM-17 · Theo dõi & kiểm duyệt đánh giá buổi học — **[KẾ HOẠCH · Đợt 3]** · **[CHƯA CHỐT: OPEN-11]**

- Danh sách đánh giá, lọc theo trường, giáo viên, số sao, khoảng thời gian, trạng thái (`ST-REVIEW`). Admin **thấy tên học viên**; giáo viên và học viên khác thì không (`BR-35`).
- Hồ sơ giáo viên trong admin (UC-ADM-06) hiện cùng chỉ số như trên app: điểm trung bình, số lượt, phân bố sao, nhận xét gần đây, xu hướng theo tháng.
- Admin **không sửa** nội dung hay số sao. Chỉ hai thao tác, đều **bắt buộc lý do**, ghi nhật ký (`BR-02`) và đảo lại được:
  - **Ẩn nhận xét** vi phạm (thô tục, lộ thông tin cá nhân, quảng cáo): chữ bị ẩn, số sao vẫn tính.
  - **Loại khỏi điểm** khi xác định không hợp lệ (đánh giá nhầm buổi, gian lận): không tính vào điểm, không hiện.
- **Đề xuất (chờ chốt `OPEN-11`):** đánh giá 1–2 sao báo admin ngay; giáo viên có điểm trung bình 30 ngày gần nhất dưới 3,5 với từ 5 lượt trở lên vào danh sách cần xử lý. Admin xử lý ngoài hệ thống (trao đổi với trường) và ghi chú kết quả.
- Gửi điểm đánh giá cho trường: chỉ sau thỏa thuận dữ liệu (`OPEN-7`, `BR-24`).

---

## 7. Use case — Học viên (`ACT-STUDENT`) và Khách (`ACT-GUEST`)

> Học viên dùng **app AMI ở chế độ học viên** (`BR-34`); mọi use case `UC-STU-*` là màn hình của chế độ này, gọi API `/v1` bằng token học viên. Khách dùng website hoặc app AMI khi chưa đăng nhập.

### UC-GST-01 · Gửi liên hệ / đăng ký tư vấn — **[ĐÃ LÀM]**

- `POST /v1/leads` (API key + throttle), `source ∈ {contact, modal, register}` → lead `Mới` (UC-SYS-01).

### UC-GST-02 · Xem thông tin công khai — **[ĐÃ LÀM]**

- `GET /v1/site`, `/license-classes`, `/courses`, `/exam-schedules`, bộ câu hỏi ôn thi… Dữ liệu công khai, cache `private;etag`.

### UC-STU-01 · ~~Tự đăng ký + xác minh email~~ — **[ĐÃ BỎ 10/12/2026]**

- Học viên không tự đăng ký tài khoản. Tài khoản do admin tạo (UC-ADM-03, UC-ADM-05). **Không** xây API đăng ký / xác minh email cho học viên. Mã `UC-STU-01` giữ lại để tránh dùng lại.

### UC-STU-02 · Đăng nhập / đăng xuất — **[KẾ HOẠCH · Đợt 1]**

- Đăng nhập bằng **email hoặc SĐT** + mật khẩu do admin đặt (`BR-31`, `BR-21`); hồ sơ chưa có email thì chỉ đăng nhập bằng SĐT; chỉ tài khoản `Hoạt động` đăng nhập được. Tài khoản bị khóa: từ chối đăng nhập, vô hiệu token. Quên mật khẩu: liên hệ AMI để admin đặt lại (UC-ADM-05).
- Học viên tự đổi mật khẩu của mình trên app sau khi đăng nhập (nhập mật khẩu cũ + mật khẩu mới). Đổi xong vô hiệu các token khác của tài khoản, giữ phiên hiện tại; ghi nhật ký (không ghi mật khẩu).

### UC-STU-03 · Xem hồ sơ & tiến độ — **[KẾ HOẠCH · Đợt 3–4]**

- Chỉ dữ liệu của hồ sơ gắn với tài khoản (UC-SYS-08). Sửa thông tin cá nhân: UC-STU-09. Tiến độ hiển thị rõ là **do giáo viên ghi nhận**, không phải dữ liệu DAT chính thức.

### UC-STU-04 · Xem ca trống & đặt ca — **[KẾ HOẠCH · Đợt 2]**

```mermaid
sequenceDiagram
    autonumber
    actor H as Học viên
    participant API as API /v1 (token)
    participant DB as lesson_slots / bookings
    participant N as UC-SYS-03

    H->>API: GET ca còn chỗ
    API->>API: Kiểm tra tài khoản Hoạt động (BR-06)
    API->>DB: Ca CÔNG BỐ, tương lai, của GV thuộc TRƯỜNG đang ghi danh (BR-10)<br/>khớp hạng ghi danh, còn chỗ
    API-->>H: Theo từng buổi (ngày, khung giờ): các GV đã khai ca vào buổi đó<br/>(địa điểm, loại buổi, chỗ còn)
    H->>API: Chọn buổi → chọn GV → POST đặt ca X của GV đó (Idempotency-Key)
    API->>DB: BEGIN, khóa dòng ca X (SELECT ... FOR UPDATE)
    API->>API: Kiểm tra: còn chỗ? chưa đặt ca X? còn định mức buổi của gói?<br/>(công nợ KHÔNG chặn đặt ca, BR-33)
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
- **Chọn giáo viên (đã chốt `OPEN-2`, `BR-32`):** học viên chọn buổi học, rồi chọn một trong các GV **đã tạo ca (thời khóa biểu) vào buổi đó**. Không có phân công GV cố định cho học viên; mỗi buổi có thể chọn GV khác. GV không khai ca vào buổi đó thì không chọn được.
- **Chưa chốt:** lượt chờ xác nhận có giữ chỗ và hết hạn sau bao lâu (`OPEN-3`).

### UC-STU-05 · Hủy lượt đặt — **[KẾ HOẠCH · Đợt 2]**

- Cho phép khi trước **hạn hủy của ca** (GV khai). Quá hạn: từ chối. Hủy sau khi GV đã xác nhận có được không: chốt ở đợt 0.
- Kết quả: booking `HV hủy`, trả chỗ, báo GV.

### UC-STU-06 · Xem học phí & công nợ — **[KẾ HOẠCH · Đợt 3]**

- Phải thu, lịch đợt, các khoản đã thu, phí phát sinh, công nợ — chỉ của chính mình.

### UC-STU-07 · Xem lịch thi, kết quả, GPLX — **[KẾ HOẠCH · Đợt 4]**

- Lịch thi của tôi (chỉ trạng thái `Đã xếp lịch` trở đi; không hiện lịch `Chờ admin duyệt`): ngày giờ, trường/địa điểm, hạng, phần thi, giấy tờ cần mang, đếm ngược ngày thi. Kết quả theo phần × lần thi, mốc GPLX.
- Nhận thông báo khi có/đổi/hủy lịch thi và nhắc gần ngày thi (UC-SYS-04, xem ở UC-STU-08).

### UC-STU-08 · Xem thông báo — **[KẾ HOẠCH · Đợt 2]**

- Danh sách thông báo lưu trong hệ thống, đánh dấu đã đọc trên app. Push (khi app ra mắt): UC-SYS-09.

### UC-STU-09 · Cập nhật hồ sơ của tôi — **[KẾ HOẠCH · Đợt 1]** · **[CHƯA CHỐT: OPEN-1 (danh sách trường)]**

```mermaid
sequenceDiagram
    autonumber
    actor H as Học viên (app)
    participant API as API /v1 (token học viên)
    participant DB as students / student_documents / profile_changes
    actor A as Admin

    H->>API: Mở "Hồ sơ của tôi"
    API-->>H: Thông tin hồ sơ, đánh dấu trường nào được sửa
    H->>API: Gửi thay đổi (chỉ trường được phép)
    API->>API: Chỉ hồ sơ của chính tài khoản (UC-SYS-08)<br/>bỏ/từ chối trường không được phép
    API->>API: Validate: email trùng hồ sơ khác, địa chỉ theo VietnamAddress (BR-22)
    alt Không hợp lệ
        API-->>H: 422 + lỗi từng trường
    else Hợp lệ
        API->>DB: Cập nhật hồ sơ + profile_changes (trước → sau, nguồn = học viên)
        API-->>H: Đã lưu
        DB-->>A: Hiện trong lịch sử cập nhật hồ sơ (UC-ADM-04)
    end
    opt Tải giấy tờ (ảnh, CCCD, giấy khám sức khỏe)
        H->>API: Tải tệp (lưu vùng riêng tư, BR-23)
        API->>DB: Giấy tờ chờ admin xác nhận (ST-DOC)
        A->>DB: Xác nhận → Đủ / yêu cầu bổ sung
    end
```

- **Đề xuất mặc định (chờ chốt `OPEN-1`):** học viên tự sửa email, ngày sinh, địa chỉ (tỉnh/phường/chi tiết), ảnh đại diện, tải giấy tờ; **chỉ admin** sửa họ tên, SĐT (định danh đăng nhập), số CCCD, hạng đăng ký, trạng thái hồ sơ, ghi danh.
- Thay đổi của học viên có hiệu lực ngay, không cần duyệt (trừ giấy tờ). Mọi thay đổi ghi `profile_changes` (`BR-29`).

### UC-STU-10 · Đánh giá buổi học — **[KẾ HOẠCH · Đợt 3]** · **[CHƯA CHỐT: OPEN-11 (hạn, tiêu chí, ngưỡng)]**

```mermaid
sequenceDiagram
    autonumber
    actor T as Giáo viên (app)
    participant API as API /v1
    participant DB as bookings / lesson_reviews / teachers
    participant N as UC-SYS-03
    actor H as Học viên (app)

    T->>API: Điểm danh Có mặt (UC-TEA-05)
    API->>DB: booking → Hoàn tất (COMMIT)
    DB-->>N: Sau commit: mời học viên đánh giá buổi học
    N-->>H: Thông báo "Đánh giá buổi học với GV …"
    H->>API: Mở buổi đã học, gửi đánh giá: số sao 1–5 (bắt buộc), tiêu chí, nhận xét (tùy chọn)
    API->>API: Kiểm tra: lượt của chính HV (UC-SYS-08), trạng thái Hoàn tất,<br/>còn trong hạn đánh giá, chưa có đánh giá cho lượt này
    alt Không hợp lệ
        API-->>H: 422 / 404 + lý do
    else Hợp lệ
        API->>DB: Tạo lesson_review (Hiển thị) — unique theo booking
        API->>DB: Tính lại điểm trung bình, số lượt của GV
        API-->>H: Đã ghi nhận đánh giá
        DB-->>N: Báo GV có đánh giá mới (không kèm tên HV)
    end
    opt Sửa trong hạn đánh giá
        H->>API: Sửa số sao / nhận xét
        API->>DB: Lưu bản mới, giữ bản cũ trong lịch sử; tính lại điểm GV
    end
```

- **Đã chốt 15/12/2026:** học viên đánh giá buổi học; chất lượng đánh giá hiển thị trên hồ sơ giáo viên (UC-STU-11, UC-TEA-09, UC-ADM-17).
- Chỉ lượt `Hoàn tất`. Lượt `Vắng mặt`, `HV hủy`, `GV hủy`, `Hết hạn chờ` **không** đánh giá được. Mỗi lượt tối đa một đánh giá (`BR-35`).
- **Đề xuất (chờ chốt `OPEN-11`):** hạn đánh giá 7 ngày sau buổi học, sửa được trong hạn; mời đánh giá một lần, không nhắc lại; tiêu chí tùy chọn: đúng giờ, dễ hiểu, thái độ, an toàn; nhận xét tối đa 500 ký tự.
- Đánh giá **không** ảnh hưởng tiến độ, lượt đặt hay điều kiện dự thi. Học viên không xóa được đánh giá đã gửi.

### UC-STU-11 · Xem hồ sơ & đánh giá giáo viên — **[KẾ HOẠCH · Đợt 3]**

- Khi chọn giáo viên để đặt ca (UC-STU-04, `BR-32`), học viên mở được hồ sơ giáo viên: họ tên, ảnh, trường, hạng dạy, **điểm trung bình, số lượt đánh giá, phân bố sao, nhận xét đang hiển thị** (mới nhất trước, không có tên người viết).
- Chỉ xem được giáo viên `Hoạt động` thuộc trường mình đang ghi danh (`BR-10`).
- Chưa đủ số lượt tối thiểu (`BR-35`): hiện "Chưa đủ đánh giá" thay cho điểm.
- Sắp xếp danh sách GV của một buổi theo điểm đánh giá: **đề xuất**, chờ chốt `OPEN-11`.

---

## 8. Use case — Giáo viên (`ACT-TEACHER`)

> Giáo viên dùng **app AMI ở chế độ giáo viên** (`BR-34`); mọi use case `UC-TEA-*` là màn hình của chế độ này, gọi API `/v1` bằng token giáo viên. Không có giao diện web cho giáo viên.

### UC-TEA-01 · Tự đăng ký, chọn trường — **[KẾ HOẠCH · Đợt 1]**

```mermaid
sequenceDiagram
    autonumber
    actor T as Giáo viên (app)
    participant API as API /v1 (giới hạn tốc độ)
    participant DB as teachers
    actor A as Admin

    T->>API: POST đăng ký (họ tên, SĐT, email, mật khẩu, trường đối tác, hạng dạy)
    API->>API: Validate, kiểm tra trùng SĐT/email giáo viên
    API->>DB: teacher(status = Chờ duyệt)
    API-->>T: 201 + token giáo viên — vào app NGAY
    T->>API: Dùng app khi chờ duyệt: xem trạng thái, sửa hồ sơ, thông báo
    T->>API: Thử tạo ca / tạo lịch thi
    API-->>T: 403 teacher_not_approved — "Tài khoản đang chờ AMI duyệt"
    A->>DB: Duyệt sau khi xác minh với trường (UC-ADM-06)
    DB-->>T: Thông báo "Tài khoản đã được duyệt" (UC-TEA-07)
    T->>API: Tạo ca (UC-TEA-03), tạo lịch thi (UC-TEA-08) — được phép
```

- Đăng ký xong **đăng nhập được luôn**, không phải chờ duyệt mới vào app (`BR-30`). Xác minh email (nếu dùng) **không chặn** đăng nhập.

### UC-TEA-02 · Đăng nhập chế độ giáo viên — **[KẾ HOẠCH · Đợt 1]**

- Đăng nhập bằng **email hoặc SĐT** + mật khẩu (`BR-31`), nhận token loại giáo viên (tách biệt phiên admin web và token học viên, `BR-25`). Đăng nhập được ở trạng thái `Chờ duyệt`, `Từ chối` và `Hoạt động`; **không** đăng nhập được khi `Bị khóa` (thu hồi mọi token, xóa token thiết bị).
- Quyền theo trạng thái (`BR-30`):

| Chức năng ở chế độ GV | Chờ duyệt / Từ chối | Hoạt động |
| --- | --- | --- |
| Xem trạng thái duyệt, lý do từ chối | ✔ | ✔ |
| Xem / sửa hồ sơ của mình (trường, hạng dạy; khi `Từ chối` thì gửi lại để duyệt) | ✔ | ✔ (đổi trường/hạng: cần duyệt lại, `OPEN-7`) |
| Thông báo, token thiết bị (UC-TEA-07, UC-SYS-09) | ✔ | ✔ |
| Tạo / sửa / xóa ca học (UC-TEA-03), xem lịch dạy (UC-TEA-06) | ✖ | ✔ |
| Xác nhận lượt đặt, điểm danh / tiến độ (UC-TEA-04, 05) | ✖ | ✔ |
| Tạo lịch thi cho học viên (UC-TEA-08), xem dữ liệu học viên | ✖ | ✔ |

- Sau đăng nhập, app đăng ký token thiết bị (UC-SYS-09).

### UC-TEA-03 · Tạo / sửa / xóa ca — **[KẾ HOẠCH · Đợt 2]**

```mermaid
flowchart TD
    S([GV mở lịch của tôi]) --> G{"Tài khoản GV<br/>Hoạt động (đã duyệt)?"}
    G -->|chưa| GE["403: chờ AMI duyệt (BR-30)"]
    G -->|rồi| A{"Thao tác?"}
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
    participant W as App AMI — chế độ GV (qua API)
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

- Danh sách thông báo của giáo viên (lượt đặt mới, học viên hủy, ca bị ảnh hưởng, tài khoản được duyệt/khóa, lịch thi mình tạo được duyệt/từ chối/đổi/hủy), đánh dấu đã đọc. Push (khi app ra mắt): UC-SYS-09.

### UC-TEA-08 · Tạo lịch thi cho học viên — **[KẾ HOẠCH · Đợt 4]** · **[CHƯA CHỐT: OPEN-10]**

```mermaid
flowchart TD
    S(["GV mở mục Lịch thi trên app"]) --> G{"Tài khoản GV<br/>Hoạt động (đã duyệt)?"}
    G -->|chưa| GE["403: chờ AMI duyệt (BR-30)"]
    G -->|rồi| K{"Kỳ thi của trường mình<br/>đã có trong hệ thống?"}
    K -->|có| K1["Chọn kỳ thi"]
    K -->|chưa| K2["Tạo kỳ thi: ngày giờ, địa điểm, hạng<br/>(trường = trường của GV, không chọn được trường khác)"]
    K1 & K2 --> H["Chọn HV: chỉ HV đang ghi danh tại trường của GV,<br/>đúng hạng của kỳ thi (BR-27) + phần thi"]
    H --> D{"HV đã có lịch thi hiệu lực<br/>trùng hạng & phần thi?"}
    D -->|có| DE["Từ chối: trùng lịch thi"]
    D -->|không| DN{"HV còn công nợ? (BR-33)"}
    DN -->|còn| DNE["Từ chối: còn nợ, báo số tiền —<br/>HV thanh toán xong mới xếp lịch"]
    DN -->|hết| C{"UC-SYS-07: đủ điều kiện dự thi?"}
    C -->|đủ| OK["Lưu → Đã xếp lịch (hoặc Chờ admin duyệt nếu OPEN-10 chốt vậy)"]
    C -->|thiếu| W["Cảnh báo điều kiện thiếu → lưu Chờ admin duyệt<br/>(GV không duyệt ngoại lệ)"]
    OK --> N["Sau commit: báo HV + bắt đầu nhắc (UC-SYS-04)"]
    W --> AD["Admin duyệt / từ chối (UC-ADM-12) → báo GV"]
    AD -->|duyệt| N
```

- GV sửa/hủy được **chỉ lịch thi do mình tạo** và **trước ngày thi**, bắt buộc lý do; mọi thay đổi báo học viên và tính lại mốc nhắc. GV không nhập kết quả thi (kết quả do admin nhập từ dữ liệu trường).
- GV xem danh sách lịch thi sắp tới của học viên trường mình (chỉ đọc với lịch do admin tạo).

### UC-TEA-09 · Xem đánh giá của tôi — **[KẾ HOẠCH · Đợt 3]**

- Giáo viên xem trên hồ sơ của mình: điểm trung bình, số lượt, phân bố sao, điểm theo tiêu chí, các nhận xét đang hiển thị kèm ngày buổi học. **Không thấy tên học viên** (`BR-35`).
- Giáo viên không sửa, ẩn hay xóa đánh giá; thấy đánh giá chưa hợp lý thì báo AMI (UC-ADM-17).
- Nhận thông báo khi có đánh giá mới (UC-TEA-07), không kèm tên học viên.
- Trả lời công khai nhận xét: **ngoài MVP**, chờ chốt `OPEN-11`.
- Giáo viên `Bị khóa`: hồ sơ không còn hiện với học viên; đánh giá vẫn được lưu và admin vẫn xem được.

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
    state "Hoạt động" as Active
    state "Bị khóa" as Locked
    [*] --> Active : admin tạo cho hồ sơ (từ lead hoặc hồ sơ có sẵn)
    Active --> Locked : admin khóa (lý do) — thu hồi token
    Locked --> Active : admin mở khóa
```

- Không có trạng thái chờ xác minh/chờ duyệt vì học viên không tự đăng ký. Tài khoản gắn cố định với một hồ sơ từ lúc tạo.

### ST-TEACHER · Tài khoản giáo viên — **[KẾ HOẠCH · Đợt 1]**

```mermaid
stateDiagram-v2
    state "Chờ duyệt" as Pending
    state "Hoạt động" as Active
    state "Từ chối" as Rejected
    state "Bị khóa (nghỉ / chuyển trường)" as Locked
    [*] --> Pending : tự đăng ký, chọn trường (đăng nhập được ngay)
    Pending --> Active : trường xác minh + admin duyệt
    Pending --> Rejected : không xác minh được (lý do)
    Rejected --> Pending : GV sửa thông tin, gửi lại
    Active --> Locked : nghỉ / chuyển trường → hủy ca tương lai
    Locked --> Active : admin mở lại (cùng trường)
    note right of Pending
        Đăng nhập được; KHÔNG tạo ca học,
        KHÔNG tạo lịch thi (BR-30)
    end note
```

- Đăng nhập được: `Chờ duyệt`, `Từ chối`, `Hoạt động`. Chỉ `Hoạt động` dùng chức năng nghiệp vụ. `Bị khóa`: không đăng nhập.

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

### ST-EXAM-REG · Lịch thi của học viên — **[KẾ HOẠCH · Đợt 4]**

```mermaid
stateDiagram-v2
    state "Chờ admin duyệt" as Pending
    state "Đã xếp lịch" as Scheduled
    state "Đã thi" as Taken
    state "Đã hủy" as Cancelled
    [*] --> Scheduled : Admin tạo (đủ ĐK hoặc duyệt ngoại lệ)<br/>/ GV tạo khi đủ ĐK (OPEN-10)
    [*] --> Pending : GV tạo khi thiếu ĐK
    Pending --> Scheduled : admin duyệt (+ lý do ngoại lệ)
    Pending --> Cancelled : admin từ chối (lý do)
    Scheduled --> Scheduled : đổi ngày/giờ (lý do) → tính lại mốc nhắc
    Scheduled --> Cancelled : hủy trước ngày thi (lý do)
    Scheduled --> Taken : admin nhập kết quả phần thi
    Taken --> [*]
    Cancelled --> [*]
    note right of Scheduled
        Chỉ trạng thái này được nhắc (UC-SYS-04)
        và hiển thị cho học viên.
    end note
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

### ST-REVIEW · Đánh giá buổi học — **[KẾ HOẠCH · Đợt 3]**

```mermaid
stateDiagram-v2
    state "Hiển thị" as Visible
    state "Ẩn nhận xét" as CommentHidden
    state "Loại khỏi điểm" as Excluded
    [*] --> Visible : HV gửi đánh giá (lượt Hoàn tất, trong hạn)
    Visible --> Visible : HV sửa trong hạn (lưu bản cũ)
    Visible --> CommentHidden : admin ẩn nhận xét vi phạm (lý do)
    CommentHidden --> Visible : admin bỏ ẩn (lý do)
    Visible --> Excluded : admin loại (lý do)
    CommentHidden --> Excluded : admin loại (lý do)
    Excluded --> Visible : admin khôi phục (lý do)
    note right of CommentHidden
        Số sao vẫn tính vào điểm GV,
        chữ nhận xét không hiện.
    end note
    note right of Excluded
        Không tính điểm, không hiện
        với GV và HV khác.
    end note
```

- Mọi lần chuyển do admin đều ghi người, thời điểm, lý do (`BR-02`). Không có trạng thái xóa.

---

## 10. Mô hình dữ liệu khái niệm

> Tên thực thể là **khái niệm**. `[có]` = bảng đã tồn tại; còn lại là kế hoạch. Khảo sát migration trước khi tạo bảng.

```mermaid
erDiagram
    ADMIN_USERS ||--o{ LEADS : "phụ trách [có]"
    LEADS ||--o{ LEAD_ACTIVITIES : "nhật ký [có]"
    LEADS |o--o| STUDENTS : "chuyển thành [có]"
    STUDENTS ||--o{ STUDENT_DOCUMENTS : "giấy tờ"
    STUDENTS ||--o| STUDENT_ACCOUNTS : "tài khoản app (admin tạo)"
    STUDENTS ||--o{ PROFILE_CHANGES : "lịch sử cập nhật (HV / admin)"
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
    BOOKINGS ||--o| LESSON_REVIEWS : "đánh giá (lượt Hoàn tất)"
    TEACHERS ||--o{ LESSON_REVIEWS : "được đánh giá"
    STUDENTS ||--o{ LESSON_REVIEWS : "viết"
    LESSON_REVIEWS ||--o{ LESSON_REVIEW_REVISIONS : "lịch sử sửa / kiểm duyệt"
    ENROLLMENTS ||--o| COURSE_COMPLETIONS : "trường xác nhận"
    ENROLLMENTS ||--o| FEE_PLANS : "học phí"
    FEE_PLANS ||--o{ INSTALLMENTS : "đợt"
    FEE_PLANS ||--o{ PAYMENTS : "khoản thu / điều chỉnh"
    ENROLLMENTS ||--o{ SCHOOL_PAYABLES : "phải trả trường"
    SCHOOLS ||--o{ EXAM_SCHEDULES : "kỳ thi [có]"
    EXAM_SCHEDULES ||--o{ EXAM_REGISTRATIONS : "dự thi"
    ENROLLMENTS ||--o{ EXAM_REGISTRATIONS : "của ghi danh"
    EXAM_REGISTRATIONS ||--o{ EXAM_RESULTS : "theo phần thi"
    EXAM_REGISTRATIONS ||--o{ EXAM_REMINDERS : "mốc nhắc đã gửi"
    ADMIN_USERS ||--o{ EXAM_REGISTRATIONS : "tạo / duyệt"
    TEACHERS ||--o{ EXAM_REGISTRATIONS : "tạo (trường mình)"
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
    EXAM_REGISTRATIONS {
        bigint id PK
        bigint exam_schedule_id FK "restrict"
        bigint enrollment_id FK
        string parts "phần thi trong lần này"
        string status "ST-EXAM-REG"
        string created_by_type "admin|teacher"
        bigint created_by_id
        json eligibility_snapshot
    }
    EXAM_REMINDERS {
        bigint id PK
        bigint exam_registration_id FK
        string milestone "vd. D-7, D-3, D-1"
        datetime exam_at "unique cùng registration + milestone"
        datetime sent_at
    }
    EXAM_RESULTS {
        bigint id PK
        bigint exam_registration_id FK
        string part "ly_thuyet|mo_phong|sa_hinh|duong_truong"
        int attempt
        string result "ST-EXAM-PART"
    }
    LESSON_REVIEWS {
        bigint id PK
        bigint booking_id FK "unique"
        bigint teacher_id FK "index"
        bigint student_id FK
        tinyint rating "1..5"
        json criteria "tiêu chí tùy chọn (OPEN-11)"
        text comment "tùy chọn"
        string status "ST-REVIEW"
        datetime editable_until
        bigint moderated_by_admin_id FK
        string moderation_reason
    }
```

- `TEACHERS` lưu sẵn `rating_avg`, `rating_count` (chỉ tính đánh giá không bị loại), cập nhật cùng transaction khi đánh giá được tạo, sửa hoặc đổi trạng thái; có lệnh tính lại toàn bộ để đối chiếu.

- `SCHOOLS` dự kiến là `exam_schools` được mở rộng (đổi khái niệm thành "trường đối tác").
- Ràng buộc DB khuyến nghị: unique `(lesson_slot_id, student_id)` cho lượt còn hiệu lực; unique ghi danh hiệu lực theo `(student_id, license_class_id)`; khóa ngoại kỳ thi → trường: **restrict**.

---

## 11. Ma trận quyền (MVP)

Ký hiệu: **C** tạo · **R** đọc · **U** sửa · **D** xóa · **A** duyệt/xác nhận · **own** chỉ của chính mình · — không có quyền.

| Đối tượng | Khách | Học viên | Giáo viên | Admin tư vấn | Admin kế toán | Admin quản trị |
| --- | --- | --- | --- | --- | --- | --- |
| Lead | C (API) | — | — | CRU (theo phân công: đợt 1) | R | CRU |
| Hồ sơ học viên | — | R own, U own (trường được phép) | R (HV đã đặt ca mình) | CRU | R | CRU |
| Giấy tờ | — | R own, C own (tải lên, chờ xác nhận) | — | CRU, A | R | CRU, A |
| Tài khoản học viên | — | R own, đổi MK own | — | C (từ lead/hồ sơ), R | — | CRU, khóa, đặt lại MK |
| Tài khoản giáo viên | — | — | C (tự đăng ký, đăng nhập ngay), R/U own | R | — | A, khóa |
| Trường đối tác | R (công khai) | R | R | R | R | CRU |
| Ghi danh | — | R own | — | CRU | R | CRU |
| Ca học | — | R (trường mình) | CRUD own (chỉ khi đã duyệt) | R | — | R |
| Lượt đặt | — | C, R own, hủy own | R, A, hủy (ca mình) | R | — | R |
| Đánh giá buổi học | — | C own (lượt Hoàn tất), R own, U own (trong hạn) | R (về mình, không thấy tên HV) | R | — | R (kèm tên HV), ẩn nhận xét / loại khỏi điểm (có lý do) |
| Hồ sơ GV + điểm đánh giá | — | R (GV Hoạt động, trường mình) | R own | R | — | R |
| Điểm danh/tiến độ | — | R own | CU (buổi mình) | R | — | RU (có lý do) |
| Học phí/thu/công nợ | — | R own | — | R | CRU (điều chỉnh có lý do) | R |
| Kỳ thi | R (lịch công khai) | R | C, R (trường mình) | R | — | CRU |
| Lịch thi của học viên | — | R own | C, R (HV trường mình), U/hủy (lịch mình tạo, trước ngày thi) — chỉ khi đã duyệt | R | — | CRU, hủy, A ngoại lệ / duyệt lịch GV tạo |
| Kết quả thi | — | R own | — | R | — | CRU |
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
| BR-06 | Học viên **không tự đăng ký**; tài khoản app chỉ do admin tạo (khi chuyển lead → hồ sơ hoặc từ hồ sơ có sẵn). Không có API đăng ký/xác minh email cho học viên. Chỉ tài khoản `Hoạt động` đăng nhập và dùng API. | KẾ HOẠCH · Đ1 |
| BR-07 | Một tài khoản gắn đúng một hồ sơ, cố định từ lúc tạo; một hồ sơ tối đa một tài khoản. Tạo nhầm: khóa và tạo tài khoản mới, không chuyển tài khoản sang hồ sơ khác. Tạo/khóa/đặt lại MK có nhật ký. | KẾ HOẠCH · Đ1 |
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
| BR-21 | Mật khẩu học viên: admin đặt mật khẩu đầu tiên khi tạo tài khoản và đặt lại khi cần (vô hiệu token cũ); học viên tự đổi trên app sau khi đăng nhập (nhập mật khẩu cũ), không bắt buộc đổi lần đầu. Không hiển thị lại mật khẩu, không ghi mật khẩu vào log/thông báo; ghi nhật ký người thực hiện và thời điểm. | KẾ HOẠCH · Đ1 |
| BR-22 | Mọi trường tỉnh/phường dùng bộ `assets/data` 34 tỉnh qua `VietnamAddress`; lưu `province_code`, `province`, `ward_id`, `ward_name`, `address_detail`; tên lấy từ bộ dữ liệu, không lấy từ request. | ĐÃ LÀM |
| BR-23 | CCCD/ảnh lưu vùng riêng tư; truy cập theo quyền; có chính sách lưu giữ/xóa theo quy định bảo vệ dữ liệu cá nhân. | KẾ HOẠCH · Đ1 |
| BR-24 | Chia sẻ dữ liệu HV/GV với trường (kể cả báo cáo) chỉ sau khi có thỏa thuận dữ liệu. | CHƯA CHỐT (OPEN-7) |
| BR-25 | Học viên và giáo viên chỉ dùng app; app gọi API `/v1` bằng token tách theo loại tài khoản (học viên/giáo viên); token loại này không gọi được API của loại kia. | KẾ HOẠCH · Đ1 |
| BR-26 | Trước khi app ra mắt chỉ lưu token thiết bị, không gửi push; gửi push khi cờ bật push được mở. Nội dung push không chứa dữ liệu nhạy cảm (số tiền, CCCD, kết quả chi tiết). | KẾ HOẠCH · Đ2/Đ5 |
| BR-27 | Lịch thi của học viên do admin hoặc giáo viên tạo. GV chỉ tạo cho HV đang ghi danh tại trường của mình, đúng hạng, vào kỳ thi của trường mình; chỉ sửa/hủy lịch do mình tạo, trước ngày thi, có lý do. GV không duyệt ngoại lệ điều kiện, không nhập kết quả. Không có hai lịch thi hiệu lực cùng (HV, hạng, phần thi). | KẾ HOẠCH · Đ4 |
| BR-28 | Khi lịch thi chuyển `Đã xếp lịch`, đổi hoặc hủy → báo HV ngay (sau commit). Gần ngày thi → nhắc theo các mốc cấu hình (mặc định D-7, D-3, D-1, giờ Việt Nam); mỗi (lịch thi, ngày thi, mốc) gửi đúng một lần; không nhắc lịch đã hủy/đã qua; không gửi bù mốc đã qua. | KẾ HOẠCH · Đ4 |
| BR-29 | Hồ sơ học viên do admin hoặc chính học viên cập nhật. Học viên chỉ sửa hồ sơ của mình và chỉ các trường được phép (OPEN-1); SĐT chỉ admin sửa; email cũng là định danh đăng nhập nên đổi email phải qua kiểm tra trùng của BR-31. Mọi thay đổi ghi `profile_changes`: người sửa, nguồn (admin/app), thời điểm, trước → sau. Vẫn áp dụng BR-05 (trùng email/SĐT) và BR-22 (địa chỉ). | KẾ HOẠCH · Đ1 |
| BR-31 | Học viên và giáo viên đăng nhập app bằng **email hoặc SĐT** cùng một mật khẩu, nhập vào một ô "Email hoặc số điện thoại": có `@` thì so email (không phân biệt hoa thường, bỏ khoảng trắng), ngược lại chuẩn hóa SĐT (UC-SYS-01) rồi so. SĐT chuẩn hóa là bắt buộc và duy nhất; email không bắt buộc với học viên (hồ sơ có thể chưa có email) nhưng nếu có thì duy nhất — trong phạm vi tài khoản học viên và trong phạm vi tài khoản giáo viên (hai loại tách nhau, `BR-25`). Đổi email/SĐT là đổi định danh đăng nhập: kiểm tra trùng như khi tạo và ghi nhật ký. Sai thông tin đăng nhập: báo lỗi chung, không tiết lộ email/SĐT có tồn tại hay không. | KẾ HOẠCH · Đ1 |
| BR-32 | Học viên chọn giáo viên theo buổi: ở mỗi buổi học (ngày, khung giờ), app liệt kê các GV đã tạo ca công bố vào buổi đó và thỏa `BR-10` (cùng trường ghi danh, đã được duyệt, dạy đúng hạng, ca còn chỗ); học viên chọn một GV để đặt ca của GV đó. Không có phân công GV cố định cho học viên; các buổi khác nhau có thể chọn GV khác nhau. | KẾ HOẠCH · Đ2 |
| BR-33 | Học viên **còn công nợ** (công nợ theo UC-SYS-06 > 0) thì **không được xếp lịch thi**: chặn cứng khi admin hoặc GV tạo lịch thi và khi admin duyệt lịch `Chờ admin duyệt`; báo số tiền còn nợ; **không** duyệt ngoại lệ được (khác `BR-15`). Công nợ **không** chặn đặt ca học. Thi lại phát sinh phí thì phải thanh toán phí đó trước khi xếp lịch thi lại. | KẾ HOẠCH · Đ4 |
| BR-34 | Học viên và giáo viên dùng **chung một app AMI** (một bản trên App Store/Google Play) với hai chế độ. Màn hình đăng nhập có lựa chọn **Học viên / Giáo viên**; chế độ giáo viên có thêm nút đăng ký (UC-TEA-01), chế độ học viên không có. Sau đăng nhập, app vào đúng chế độ theo loại token và chỉ hiện chức năng của chế độ đó; token vẫn tách theo loại (`BR-25`). Người có cả hai tài khoản đổi chế độ bằng cách đăng xuất rồi đăng nhập chế độ kia. Khi chưa đăng nhập, app hiện nội dung công khai (chế độ khách). Token thiết bị gắn với tài khoản đang đăng nhập; đăng xuất thì hủy token đó (UC-SYS-09). | KẾ HOẠCH · Đ1 |
| BR-30 | Giáo viên tự đăng ký đăng nhập được ngay (cả khi `Chờ duyệt`/`Từ chối`), nhưng chỉ tài khoản `Hoạt động` (admin đã duyệt sau khi xác minh với trường) mới được tạo/sửa ca học, xác nhận lượt đặt, điểm danh, tạo lịch thi và xem dữ liệu học viên. Server chặn bằng 403 `teacher_not_approved`. GV chưa duyệt không hiện với học viên. | KẾ HOẠCH · Đ1 |
| BR-35 | Đánh giá buổi học: chỉ học viên của lượt `Hoàn tất` được đánh giá, mỗi lượt tối đa một đánh giá, trong hạn đánh giá (`OPEN-11`); số sao 1–5 bắt buộc, tiêu chí và nhận xét tùy chọn. Hồ sơ giáo viên hiện điểm trung bình (một chữ số thập phân), số lượt, phân bố sao và nhận xét đang hiển thị, tính từ đánh giá **không bị loại**; dưới số lượt tối thiểu (đề xuất 5, `OPEN-11`) thì hiện "Chưa đủ đánh giá". Giáo viên và học viên khác không thấy tên người đánh giá; admin thấy. Không ai sửa nội dung hay xóa đánh giá của học viên; admin chỉ ẩn nhận xét hoặc loại khỏi điểm, bắt buộc lý do, có nhật ký và đảo lại được. Đánh giá không ảnh hưởng tiến độ, lượt đặt, điều kiện dự thi. | KẾ HOẠCH · Đ3 |

---

## 13. Câu hỏi mở (không được tự quyết)

| ID | Câu hỏi | Ảnh hưởng use case | Mức |
| --- | --- | --- | --- |
| OPEN-1 | ~~Tên đăng nhập của học viên là SĐT chuẩn hóa hay email?~~ **Đã chốt 10/12/2026:** học viên và giáo viên đăng nhập bằng **email hoặc SĐT** (`BR-31`). **Còn mở:** học viên được tự sửa những trường hồ sơ nào, thay đổi có cần admin duyệt không? | UC-ADM-03/05, UC-STU-02/09, UC-TEA-01/02 | Chặn đợt 1 |
| OPEN-2 | ~~HV chọn tự do GV trong trường hay chỉ GV được phân công?~~ **Đã chốt 10/12/2026:** HV chọn trong các GV đã tạo ca (thời khóa biểu) vào buổi học đó (`BR-32`); không phân công GV cố định. | UC-STU-04 | Đã chốt |
| OPEN-3 | Lượt chờ xác nhận có giữ chỗ? Hết hạn sau bao lâu? Xác nhận vượt sức chứa xử lý thế nào? | UC-STU-04, UC-TEA-04, ST-BOOKING | Chặn đợt 2 |
| OPEN-4 | Hạn chót GV được sửa/xóa ca đã có người đặt? Cần admin duyệt? Sửa nhỏ có hủy lượt? | UC-TEA-03, UC-SYS-05 | Chặn đợt 2 |
| OPEN-5 | ~~Công nợ có chặn đặt lịch/dự thi?~~ **Đã chốt 10/12/2026:** còn công nợ thì **chặn xếp lịch thi**; không chặn đặt ca học (`BR-33`). | UC-STU-04, UC-ADM-12, UC-TEA-08, đường găng | Đã chốt |
| OPEN-6 | ~~Admin đặt mật khẩu hay gửi liên kết đặt mật khẩu một lần?~~ **Đã chốt 10/12/2026:** admin đặt mật khẩu đầu tiên và đặt lại được; học viên tự đổi sau khi đăng nhập (`BR-21`). | UC-ADM-05, UC-STU-02 | Đã chốt |
| OPEN-7 | Thỏa thuận dữ liệu với trường; quy trình trường xác minh GV. | UC-ADM-06, UC-ADM-14 | Cao |
| OPEN-8 | Vắng mặt nhiều lần; đỗ nhưng còn nợ; bảo lưu/bỏ học/chuyển trường và công nợ. | UC-TEA-05, ST-STUDENT, ST-LICENSE | Trung bình |
| OPEN-9 | ~~Một app hai vai trò hay hai app riêng?~~ **Đã chốt 11/12/2026:** một app AMI, hai chế độ học viên và giáo viên (`BR-34`). **Còn mở:** công nghệ (native/đa nền tảng), ai làm app, tài khoản App Store/Google Play, dịch vụ push, phiên bản tối thiểu, bắt cập nhật. | UC-STU-*, UC-TEA-*, UC-SYS-09 | Chặn đợt 1 |
| OPEN-10 | Lịch thi do GV tạo khi **đủ** điều kiện có hiệu lực ngay hay luôn cần admin xác nhận? Mốc nhắc lịch thi (mặc định đề xuất D-7, D-3, D-1 lúc 08:00) và kênh nhắc (app, email, SMS/Zalo ngoài MVP). | UC-TEA-08, UC-ADM-12, UC-SYS-04, ST-EXAM-REG | Chặn đợt 4 |
| OPEN-11 | Chi tiết đánh giá buổi học: hạn đánh giá và hạn sửa (đề xuất 7 ngày); có tiêu chí riêng không, tiêu chí nào; số lượt tối thiểu để hiện điểm (đề xuất 5); có sắp xếp GV theo điểm khi học viên chọn không; ngưỡng cảnh báo GV điểm thấp; GV có được trả lời nhận xét không; có hiện điểm trên website công khai và gửi cho trường không (liên quan `OPEN-7`). | UC-STU-10/11, UC-TEA-09, UC-ADM-17, BR-35 | Chặn đợt 3 |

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
| UC-TEA-08, lịch thi HV, nhắc lịch thi (BR-27, BR-28) | 4 | Chưa có `exam_registrations`, `exam_reminders`; `ExamSchedule` hiện chỉ là danh mục kỳ thi công khai |
| UC-STU-01 | — | Đã bỏ 10/12/2026: không xây đăng ký học viên |
| UC-STU-10/11, UC-TEA-09, UC-ADM-17, đánh giá buổi học (BR-35) | 3 | Chưa có `teachers`, `bookings`, `lesson_reviews` |
| Còn lại (UC-SYS-03..09, UC-ADM-05/06/08..14/16, UC-STU-*, UC-TEA-*) | 1–4 | Chưa có |

---

## 15. Phân rã chức năng (BFD) & biểu đồ hoạt động

**Biểu đồ phân rã chức năng (BFD)** chia hệ thống thành các nhóm chức năng và chức năng lá, trả lời câu hỏi "hệ thống **làm gì**". Mỗi chức năng lá (`FN-xx-yy`) có một **biểu đồ hoạt động (activity diagram)** trả lời câu hỏi "chức năng đó **chạy như thế nào**": qua những bước nào, rẽ nhánh ở đâu, ai làm bước nào.

- Mỗi chức năng lá gom một hoặc nhiều use case ở mục 5–8. Nhãn trạng thái của chức năng lấy theo các use case đó.
- Biểu đồ hoạt động vẽ bằng `flowchart` có **làn (swimlane)** theo tác nhân: hình tròn = bắt đầu, hình tròn kép = kết thúc, hình thoi = điều kiện rẽ nhánh.
- Biểu đồ hoạt động là góc nhìn tổng hợp. Chi tiết ràng buộc nằm ở use case và quy tắc `BR-*`; nếu lệch nhau, **use case thắng**.

```mermaid
flowchart TD
    ROOT["Nền tảng quản lý học viên AMI"]
    subgraph F01["FN-01 Tuyển sinh & tư vấn"]
        direction TB
        F0101["FN-01-01<br/>Cung cấp thông tin công khai"] ~~~ F0102["FN-01-02<br/>Tiếp nhận lead"] ~~~ F0103["FN-01-03<br/>Chăm sóc lead"] ~~~ F0104["FN-01-04<br/>Chuyển lead → hồ sơ"]
    end
    subgraph F02["FN-02 Hồ sơ & tài khoản HV"]
        direction TB
        F0201["FN-02-01<br/>Quản lý hồ sơ & giấy tờ"] ~~~ F0202["FN-02-02<br/>Cấp & quản lý tài khoản app"] ~~~ F0203["FN-02-03<br/>Chuyển trạng thái hồ sơ"] ~~~ F0204["FN-02-04<br/>Ghi danh khóa tại trường"]
    end
    subgraph F03["FN-03 Giáo viên & trường"]
        direction TB
        F0301["FN-03-01<br/>Danh mục trường đối tác"] ~~~ F0302["FN-03-02<br/>Đăng ký & duyệt giáo viên"] ~~~ F0303["FN-03-03<br/>Báo cáo hoạt động GV"]
    end
    subgraph F04["FN-04 Lịch học & đào tạo"]
        direction TB
        F0401["FN-04-01<br/>Khai ca học"] ~~~ F0402["FN-04-02<br/>Đặt & hủy ca"] ~~~ F0403["FN-04-03<br/>Xác nhận lượt đặt"] ~~~ F0404["FN-04-04<br/>Điểm danh & tiến độ"] ~~~ F0405["FN-04-05<br/>Đánh giá buổi học"]
    end
    subgraph F05["FN-05 Tài chính"]
        direction TB
        F0501["FN-05-01<br/>Lập học phí & đợt thu"] ~~~ F0502["FN-05-02<br/>Ghi nhận thu & điều chỉnh"]
    end
    subgraph F06["FN-06 Thi & GPLX"]
        direction TB
        F0601["FN-06-01<br/>Xác nhận hoàn thành khóa"] ~~~ F0602["FN-06-02<br/>Xếp lịch thi cho HV"] ~~~ F0603["FN-06-03<br/>Nhập kết quả & thi lại"] ~~~ F0604["FN-06-04<br/>Theo dõi & giao GPLX"]
    end
    subgraph F07["FN-07 Thông báo & nhắc lịch"]
        direction TB
        F0701["FN-07-01<br/>Gửi thông báo"] ~~~ F0702["FN-07-02<br/>Nhắc lịch học / thi"]
    end
    subgraph F08["FN-08 Quản trị hệ thống"]
        direction TB
        F0801["FN-08-01<br/>Tài khoản & vai trò admin"] ~~~ F0802["FN-08-02<br/>Nhật ký & kiểm soát truy cập"]
    end
    ROOT --> F01 & F02 & F03 & F04
    ROOT --> F05 & F06 & F07 & F08
```

### FN-01 · Tuyển sinh & tư vấn

Từ lúc khách biết đến AMI tới khi lead được chốt và chuyển thành hồ sơ học viên.

### FN-01-01 · Cung cấp thông tin công khai — **[ĐÃ LÀM]**

- **Use case:** UC-GST-02.
- **Mục tiêu:** khách xem trường, hạng, khóa học, kỳ thi, bộ câu hỏi ôn thi mà không cần tài khoản.

```mermaid
flowchart TD
    subgraph KH["Khách"]
        S(("Bắt đầu")) --> K1["Mở website / app"]
        K3["Xem trường, hạng, khóa, kỳ thi, ôn thi"] --> K4{"Muốn được tư vấn?"}
        K4 -->|"không"| E((("Kết thúc")))
    end
    subgraph HT["Hệ thống"]
        H1["Kiểm tra API key ứng dụng"] --> H2["Đọc dữ liệu công khai<br/>GET /v1/site, license-classes, courses, exam-schedules"]
        H2 --> H3["Trả dữ liệu (cache private; etag)"]
    end
    K1 --> H1
    H3 --> K3
    K4 -->|"có"| N["Sang FN-01-02 Tiếp nhận lead"]
```

### FN-01-02 · Tiếp nhận lead — **[ĐÃ LÀM]**

- **Use case:** UC-GST-01, UC-ADM-01, UC-SYS-01.
- **Mục tiêu:** mọi nguồn liên hệ (form website/app, admin nhập tay) đều thành một lead `Mới`, có SĐT chuẩn hóa và cảnh báo trùng.

```mermaid
flowchart TD
    subgraph KH["Khách"]
        S1(("Bắt đầu")) --> K1["Điền form liên hệ / đăng ký tư vấn"]
        K2["Nhận thông báo lỗi, sửa lại"]
    end
    subgraph AD["Admin"]
        S2(("Bắt đầu")) --> A1["Mở modal Tạo lead"]
        A1 --> A2["Nhập tên, SĐT, email, nhu cầu,<br/>tỉnh → phường, người phụ trách"]
    end
    subgraph HT["Hệ thống"]
        H1["POST /v1/leads<br/>API key + throttle"] --> H2{"Dữ liệu hợp lệ?"}
        H3{"Địa chỉ đúng bộ 34 tỉnh<br/>(BR-22)?"}
        H4["Chuẩn hóa SĐT → phone_normalized"] --> H5["Tạo lead trạng thái Mới"]
        H5 --> H6["Ghi lead_activities.created<br/>(kèm phân công nếu có)"]
        H6 --> H7["Đếm lead trùng SĐT để cảnh báo"]
        H7 --> E((("Kết thúc")))
    end
    K1 --> H1
    H2 -->|"không"| K2 --> K1
    H2 -->|"có"| H4
    A2 --> H3
    H3 -->|"không"| A2
    H3 -->|"có"| H4
```

### FN-01-03 · Chăm sóc lead — **[ĐÃ LÀM]**

- **Use case:** UC-ADM-02.
- **Mục tiêu:** tư vấn viên cập nhật trạng thái, phân công, lịch hẹn, ghi chú; mọi thay đổi để lại nhật ký bất biến.

```mermaid
flowchart TD
    subgraph AD["Admin (tư vấn)"]
        S(("Bắt đầu")) --> A1["Mở chi tiết lead"]
        A2{"Thao tác?"}
        A3["Đổi trạng thái / phân công /<br/>lịch hẹn / thông tin liên hệ"]
        A4["Thêm ghi chú tiến trình"]
        A5["Sửa theo thông báo lỗi"]
    end
    subgraph HT["Hệ thống"]
        H1["Hiển thị lead + tối đa 5 lead trùng SĐT + nhật ký"]
        H2{"Lead đã chuyển hồ sơ<br/>và đổi trạng thái?"}
        H3{"Hẹn gặp có ngày giờ?<br/>Thất bại có lý do?"}
        H4["BEGIN → cập nhật lead<br/>→ log từng mục thay đổi → COMMIT"]
        H5["Ghi note (không sửa / xóa)"]
        H6{"Trạng thái mới = Đã chốt?"}
        E((("Kết thúc")))
    end
    A1 --> H1 --> A2
    A2 -->|"cập nhật"| A3 --> H2
    A2 -->|"ghi chú"| A4 --> H5 --> E
    H2 -->|"có"| A5
    H2 -->|"không"| H3
    H3 -->|"thiếu"| A5 --> A3
    H3 -->|"đủ"| H4 --> H6
    H6 -->|"không"| E
    H6 -->|"có"| N["Sẵn sàng FN-01-04 Chuyển lead → hồ sơ"]
```

### FN-01-04 · Chuyển lead → hồ sơ — **[ĐÃ LÀM]**, **[KẾ HOẠCH · Đợt 1: tạo tài khoản app cùng lúc]**

- **Use case:** UC-ADM-03, UC-ADM-05, UC-SYS-01.
- **Mục tiêu:** lead `Đã chốt` sinh đúng một hồ sơ học viên, không trùng SĐT/email; có thể tạo luôn tài khoản app trong cùng transaction.

```mermaid
flowchart TD
    subgraph AD["Admin"]
        S(("Bắt đầu")) --> A1["Bấm Chuyển hồ sơ<br/>(tùy chọn: tích Tạo tài khoản app)"]
        A2["Đọc lỗi, xử lý lead / hồ sơ trùng"]
    end
    subgraph HT["Hệ thống"]
        H1{"Lead = Đã chốt?"} -->|"có"| H2{"Lead đã có hồ sơ?"}
        H2 -->|"không"| H3{"Trùng SĐT chuẩn hóa<br/>hoặc email với hồ sơ khác?"}
        H3 -->|"không"| H4["BEGIN → tạo hồ sơ trạng thái Mới<br/>(sao chép liên hệ, địa chỉ, nhu cầu)"]
        H4 --> H5{"Có tích Tạo tài khoản app?"}
        H5 -->|"có"| H6{"SĐT / email đã dùng cho<br/>tài khoản HV khác? (BR-31)"}
        H6 -->|"không"| H7["Tạo tài khoản Hoạt động<br/>gắn cố định hồ sơ (BR-07)"]
        H6 -->|"có"| H8["ROLLBACK"]
        H5 -->|"không"| H9["Ghi lead_activities.converted"]
        H7 --> H9 --> H10["COMMIT → khóa trạng thái lead<br/>(lead không bị xóa)"]
        H10 --> E((("Kết thúc")))
    end
    A1 --> H1
    H1 -->|"không"| A2
    H2 -->|"có"| A2
    H3 -->|"có"| A2
    H8 --> A2
```

### FN-02 · Hồ sơ & tài khoản học viên

Quản lý thông tin, giấy tờ, tài khoản app, trạng thái và ghi danh của học viên.

### FN-02-01 · Quản lý hồ sơ & giấy tờ — **[ĐÃ LÀM: danh sách]**, **[KẾ HOẠCH · Đợt 1]**

- **Use case:** UC-ADM-04, UC-STU-09, ST-DOC.
- **Mục tiêu:** học viên tự sửa các trường được phép và tải giấy tờ trên app; admin sửa mọi trường và xác nhận giấy tờ; mọi thay đổi ghi lịch sử (`BR-29`).

```mermaid
flowchart TD
    subgraph HV["Học viên (app)"]
        S1(("Bắt đầu")) --> V1["Mở Hồ sơ của tôi"]
        V2{"Thao tác?"}
        V3["Sửa trường được phép<br/>(email, ngày sinh, địa chỉ, ảnh)"]
        V4["Tải giấy tờ: ảnh, CCCD,<br/>giấy khám sức khỏe"]
        V5["Nhận lỗi từng trường, sửa lại"]
    end
    subgraph AD["Admin"]
        S2(("Bắt đầu")) --> A1["Mở hồ sơ, sửa mọi trường"]
        A2{"Giấy tờ đạt?"}
        A3["Yêu cầu bổ sung (ghi lý do)"]
    end
    subgraph HT["Hệ thống"]
        H1{"Đúng hồ sơ của tài khoản?<br/>(UC-SYS-08)"}
        H2{"Hợp lệ? email không trùng,<br/>địa chỉ theo BR-22"}
        H3["Lưu hồ sơ + profile_changes<br/>(ai, lúc nào, trước → sau)"]
        H4["Lưu tệp vùng riêng tư (BR-23)<br/>giấy tờ: chờ xác nhận"]
        H5["Giấy tờ = Đủ"]
        H6["Báo học viên"]
        E((("Kết thúc")))
        X["404, không lộ hồ sơ khác"]
    end
    V1 --> V2
    V2 -->|"sửa thông tin"| V3 --> H1
    V2 -->|"giấy tờ"| V4 --> H4 --> A2
    H1 -->|"không"| X
    H1 -->|"có"| H2
    A1 --> H2
    H2 -->|"không"| V5 --> V3
    H2 -->|"có"| H3 --> E
    A2 -->|"có"| H5 --> H6
    A2 -->|"không"| A3 --> H6 --> E
```

### FN-02-02 · Cấp & quản lý tài khoản app — **[KẾ HOẠCH · Đợt 1]**

- **Use case:** UC-ADM-05, UC-STU-02, ST-ACCOUNT.
- **Mục tiêu:** chỉ admin tạo tài khoản học viên (`BR-06`); một tài khoản gắn cố định một hồ sơ (`BR-07`); đặt lại mật khẩu, khóa/mở khóa có nhật ký.

```mermaid
flowchart TD
    subgraph AD["Admin"]
        S(("Bắt đầu")) --> A1["Mở hồ sơ học viên"]
        A1 --> A2{"Thao tác?"}
        A3["Báo thông tin đăng nhập +<br/>mật khẩu đầu tiên (BR-21)"]
        A4["Nhập lý do khóa"]
    end
    subgraph HT["Hệ thống"]
        H1{"Hồ sơ chưa có tài khoản<br/>và SĐT/email chưa dùng? (BR-31)"}
        H2["Tạo tài khoản Hoạt động<br/>+ audit (không lưu mật khẩu rõ)"]
        H3["Cập nhật hash mật khẩu<br/>vô hiệu token cũ + audit"]
        H4["Bị khóa: thu hồi token,<br/>xóa token thiết bị + audit"]
        H5{"Tài khoản Hoạt động<br/>và đúng mật khẩu?"}
        H6["Cấp token học viên<br/>+ lưu token thiết bị (UC-SYS-09)"]
        X["Báo lỗi"]
        E((("Kết thúc")))
    end
    subgraph HV["Học viên (app)"]
        V1["Đăng nhập app"]
        V2["Dùng app"]
    end
    A2 -->|"tạo tài khoản"| H1
    H1 -->|"không"| X --> E
    H1 -->|"có"| H2 --> A3 --> V1
    A2 -->|"đặt lại mật khẩu"| H3 --> A3
    A2 -->|"khóa"| A4 --> H4 --> E
    V1 --> H5
    H5 -->|"không"| X
    H5 -->|"có"| H6 --> V2 --> E
```

### FN-02-03 · Chuyển trạng thái hồ sơ — **[KẾ HOẠCH · Đợt 1]**

- **Use case:** UC-ADM-09, UC-SYS-07, ST-STUDENT.
- **Mục tiêu:** chuyển trạng thái theo đúng máy trạng thái; điều kiện thiếu chỉ là **cảnh báo**, admin được duyệt ngoại lệ có lý do (`BR-15`).

```mermaid
flowchart TD
    subgraph AD["Admin"]
        S(("Bắt đầu")) --> A1["Chọn trạng thái đích cho hồ sơ"]
        A2{"Duyệt ngoại lệ?"}
        A3["Nhập lý do ngoại lệ"]
    end
    subgraph HT["Hệ thống"]
        H1{"Chuyển hợp lệ theo<br/>ST-STUDENT?"}
        H2{"Đủ điều kiện? giấy tờ,<br/>công nợ, hoàn thành khóa"}
        H3["Cảnh báo, liệt kê từng điều kiện thiếu"]
        H4["Ghi quyết định ngoại lệ:<br/>người, lý do, thời điểm, điều kiện thiếu"]
        H5["Chuyển trạng thái"]
        H6["Lưu snapshot điều kiện<br/>+ status_history"]
        X["Báo lỗi: không thể chuyển"]
        E((("Kết thúc")))
    end
    A1 --> H1
    H1 -->|"không"| X --> E
    H1 -->|"có"| H2
    H2 -->|"đủ"| H5
    H2 -->|"thiếu"| H3 --> A2
    A2 -->|"không"| E
    A2 -->|"có"| A3 --> H4 --> H5
    H5 --> H6 --> E
```

### FN-02-04 · Ghi danh khóa tại trường — **[KẾ HOẠCH · Đợt 1]**

- **Use case:** UC-ADM-08, ST-ENROLL.
- **Mục tiêu:** gắn học viên vào khóa của một trường đối tác; tối đa một ghi danh hiệu lực cho mỗi hạng (`BR-09`).

```mermaid
flowchart TD
    subgraph AD["Admin"]
        S(("Bắt đầu")) --> A1["Mở hồ sơ → Ghi danh"]
        A1 --> A2["Nhập trường, hạng, mã khóa,<br/>ngày khai giảng / bế giảng, gói học AMI"]
        A3{"Đây là chuyển trường?"}
    end
    subgraph HT["Hệ thống"]
        H1{"Đã có ghi danh hiệu lực<br/>cùng hạng?"}
        H2["Kết thúc ghi danh cũ<br/>(giữ lịch sử)"]
        H3["Tạo ghi danh hiệu lực<br/>+ định mức buổi theo gói"]
        H4["Ghi nhật ký"]
        X["Từ chối: trùng ghi danh hạng này (BR-09)"]
        E((("Kết thúc")))
    end
    subgraph HV["Học viên"]
        V1["Thấy ca của GV thuộc trường<br/>đã ghi danh (FN-04-02)"]
    end
    A2 --> H1
    H1 -->|"không"| H3
    H1 -->|"có"| A3
    A3 -->|"có"| H2 --> H3
    A3 -->|"không"| X --> E
    H3 --> H4 --> V1 --> E
```

### FN-03 · Giáo viên & trường đối tác

Danh mục trường, vòng đời tài khoản giáo viên và báo cáo cho trường.

### FN-03-01 · Danh mục trường đối tác — **[ĐÃ LÀM một phần]**, **[KẾ HOẠCH · Đợt 1]**

- **Use case:** UC-ADM-07.
- **Mục tiêu:** một danh mục trường dùng chung cho đào tạo và thi (`BR-08`), tỉnh theo bộ dữ liệu 34 tỉnh (`BR-22`).

```mermaid
flowchart TD
    subgraph TR["Trường đối tác (ngoài hệ thống)"]
        S(("Bắt đầu")) --> T1["Cung cấp thông tin trường,<br/>hạng đào tạo, đầu mối"]
    end
    subgraph AD["Admin"]
        A1{"Cách nhập?"}
        A2["Nhập tay trong modal"]
        A3["Nhập file danh sách"]
        A4["Sửa dữ liệu lỗi"]
    end
    subgraph HT["Hệ thống"]
        H1{"Hợp lệ? mã không trùng,<br/>tỉnh có trong bộ 34 tỉnh"}
        H2["Lưu exam_schools"]
        H3["Dùng cho: trang công khai, GV chọn trường,<br/>ghi danh, kỳ thi"]
        E((("Kết thúc")))
    end
    T1 --> A1
    A1 -->|"một trường"| A2 --> H1
    A1 -->|"nhiều trường"| A3 --> H1
    H1 -->|"không"| A4 --> H1
    H1 -->|"có"| H2 --> H3 --> E
```

### FN-03-02 · Đăng ký & duyệt giáo viên — **[KẾ HOẠCH · Đợt 1]**

- **Use case:** UC-TEA-01, UC-TEA-02, UC-ADM-06, ST-TEACHER.
- **Mục tiêu:** giáo viên vào app ngay sau khi đăng ký, nhưng chỉ được khai ca / tạo lịch thi sau khi admin xác minh với trường và duyệt (`BR-30`).

```mermaid
flowchart TD
    subgraph GV["Giáo viên (app)"]
        S(("Bắt đầu")) --> G1["Đăng ký: họ tên, SĐT, email,<br/>mật khẩu, trường, hạng dạy"]
        G2["Vào app ngay, chức năng nghiệp vụ bị khóa"]
        G3["Xem lý do, sửa thông tin, gửi lại"]
        G4["Khai ca, tạo lịch thi"]
    end
    subgraph HT["Hệ thống"]
        H1{"Hợp lệ, không trùng<br/>SĐT / email GV?"}
        H2["Tạo GV Chờ duyệt + token"]
        H3["Từ chối: lưu lý do, báo GV"]
        H4["Hoạt động: mở quyền,<br/>lưu hạng dạy, người duyệt, báo GV"]
        X["Báo lỗi"]
        E((("Kết thúc")))
    end
    subgraph AD["Admin"]
        A1["Hàng đợi GV chờ duyệt"]
        A2["Liên hệ trường xác minh"]
    end
    subgraph TR["Trường đối tác"]
        T1{"Xác nhận GV công tác<br/>và hạng được dạy?"}
    end
    G1 --> H1
    H1 -->|"không"| X --> G1
    H1 -->|"có"| H2 --> G2
    H2 --> A1 --> A2 --> T1
    T1 -->|"không"| H3 --> G3 --> H2
    T1 -->|"có"| H4 --> G4 --> E
```

### FN-03-03 · Báo cáo hoạt động GV theo trường — **[KẾ HOẠCH · Đợt 3]** · **[CHƯA CHỐT: OPEN-7]**

- **Use case:** UC-ADM-14.
- **Mục tiêu:** admin xuất báo cáo ca đã mở, lượt đặt, buổi đã dạy, điểm danh của giáo viên một trường để gửi trường; chỉ phát hành khi đã có thỏa thuận dữ liệu.

```mermaid
flowchart TD
    subgraph AD["Admin"]
        S(("Bắt đầu")) --> A1["Chọn trường, khoảng thời gian"]
        A2["Xem, xuất báo cáo"]
        A3["Gửi trường"]
    end
    subgraph HT["Hệ thống"]
        H1{"Đã có thỏa thuận dữ liệu<br/>với trường? (OPEN-7)"}
        H2["Tổng hợp ca, lượt đặt,<br/>buổi đã dạy, điểm danh"]
        X["Không cho xuất"]
        E((("Kết thúc")))
    end
    subgraph TR["Trường đối tác"]
        T1["Nhận báo cáo"]
    end
    A1 --> H1
    H1 -->|"chưa"| X --> E
    H1 -->|"rồi"| H2 --> A2 --> A3 --> T1 --> E
```

### FN-04 · Lịch học & đào tạo

Giáo viên khai ca, học viên đặt ca, giáo viên xác nhận, điểm danh và ghi tiến độ.

### FN-04-01 · Khai ca học — **[KẾ HOẠCH · Đợt 2]**

- **Use case:** UC-TEA-03, UC-SYS-05.
- **Mục tiêu:** giáo viên đã duyệt tạo/sửa/xóa ca; ca công bố ngay (`BR-11`); sửa/xóa ca có lượt đặt thì hủy lượt và báo học viên đặt lại.

```mermaid
flowchart TD
    subgraph GV["Giáo viên (app)"]
        S(("Bắt đầu")) --> G1["Mở Lịch của tôi"]
        G2{"Thao tác?"}
        G3["Nhập thời gian, địa điểm, loại buổi,<br/>sức chứa, hạn hủy"]
        G4["Chọn ca, sửa / xóa"]
    end
    subgraph HT["Hệ thống"]
        H1{"GV Hoạt động?"}
        H2{"Trùng giờ với ca khác<br/>của chính GV?"}
        H3["Lưu, ca công bố ngay"]
        H4{"Ca có lượt đặt còn hiệu lực?"}
        H5["Sửa / xóa ngay"]
        H6{"Còn trong hạn được sửa?<br/>(OPEN-4)"}
        H7["BEGIN: sửa / xóa ca + hủy mọi lượt<br/>(UC-SYS-05) + lịch sử → COMMIT"]
        X1["403 teacher_not_approved"]
        X2["Từ chối"]
        E((("Kết thúc")))
    end
    subgraph HV["Học viên"]
        V1["Nhận thông báo, đặt lại ca khác"]
    end
    G1 --> H1
    H1 -->|"chưa"| X1 --> E
    H1 -->|"rồi"| G2
    G2 -->|"tạo"| G3 --> H2
    H2 -->|"có"| X2 --> E
    H2 -->|"không"| H3 --> E
    G2 -->|"sửa / xóa"| G4 --> H4
    H4 -->|"không"| H5 --> E
    H4 -->|"có"| H6
    H6 -->|"không"| X2
    H6 -->|"có"| H7 --> V1 --> E
```

### FN-04-02 · Đặt & hủy ca — **[KẾ HOẠCH · Đợt 2]**

- **Use case:** UC-STU-04, UC-STU-05.
- **Mục tiêu:** học viên chỉ thấy ca của GV thuộc trường đang ghi danh (`BR-10`); không vượt sức chứa, không đặt trùng (`BR-17`); hủy trước hạn hủy của ca.

```mermaid
flowchart TD
    subgraph HV["Học viên (app)"]
        S(("Bắt đầu")) --> V1{"Muốn làm gì?"}
        V2["Chọn buổi, chọn GV đã khai ca<br/>vào buổi đó (BR-32) → ca X"]
        V3["Chọn lượt đặt cần hủy"]
        V4["Nhận lỗi kèm lý do"]
    end
    subgraph HT["Hệ thống"]
        H1["Lọc ca công bố, tương lai, GV thuộc trường<br/>đang ghi danh, khớp hạng, còn chỗ"]
        H2["BEGIN, khóa dòng ca X"]
        H3{"Còn chỗ? chưa đặt ca X?<br/>còn định mức buổi?<br/>(công nợ không chặn, BR-33)"}
        H4["Lượt đặt: Chờ GV xác nhận<br/>→ COMMIT"]
        H5{"Trước hạn hủy của ca?"}
        H6["Lượt: HV hủy, trả chỗ"]
        X["ROLLBACK"]
        E((("Kết thúc")))
    end
    subgraph GV["Giáo viên"]
        G1["Nhận thông báo lượt đặt mới<br/>(FN-04-03)"]
        G2["Nhận thông báo HV hủy"]
    end
    V1 -->|"đặt ca"| H1 --> V2 --> H2 --> H3
    H3 -->|"không"| X --> V4 --> E
    H3 -->|"có"| H4 --> G1 --> E
    V1 -->|"hủy"| V3 --> H5
    H5 -->|"không"| V4
    H5 -->|"có"| H6 --> G2 --> E
```

### FN-04-03 · Xác nhận lượt đặt — **[KẾ HOẠCH · Đợt 2]**

- **Use case:** UC-TEA-04.
- **Mục tiêu:** giáo viên xác nhận hoặc từ chối (có lý do) lượt đặt; xác nhận phải kiểm tra lại sức chứa nếu lượt chờ không giữ chỗ (`OPEN-3`).

```mermaid
flowchart TD
    subgraph GV["Giáo viên (app)"]
        S(("Bắt đầu")) --> G1["Mở lượt đặt Chờ xác nhận"]
        G1 --> G2{"Quyết định?"}
        G3["Nhập lý do từ chối"]
    end
    subgraph HT["Hệ thống"]
        H1{"Ca còn sức chứa?<br/>(kiểm tra trong transaction)"}
        H2["Lượt: Xác nhận"]
        H3["Lượt: GV hủy + lý do"]
        H4["Báo học viên"]
        H5["Đưa vào lịch nhắc (FN-07-02)"]
        E((("Kết thúc")))
    end
    subgraph HV["Học viên"]
        V1["Đến học theo lịch"]
        V2["Đặt ca khác"]
    end
    G2 -->|"xác nhận"| H1
    H1 -->|"có"| H2 --> H4 --> H5 --> V1 --> E
    H1 -->|"hết chỗ"| H3
    G2 -->|"từ chối"| G3 --> H3 --> V2 --> E
```

### FN-04-04 · Điểm danh & tiến độ — **[KẾ HOẠCH · Đợt 3]**

- **Use case:** UC-TEA-05, UC-ADM-16.
- **Mục tiêu:** giáo viên điểm danh, ghi tiến độ sau khi buổi diễn ra (`BR-18`); mỗi lần sửa là một phiên bản mới; admin điều chỉnh phải có lý do (`BR-02`).

```mermaid
flowchart TD
    subgraph GV["Giáo viên (app)"]
        S1(("Bắt đầu")) --> G1["Mở buổi mình phụ trách"]
        G2["Ghi có mặt / vắng, giờ học,<br/>km, nhận xét"]
    end
    subgraph HT["Hệ thống"]
        H1{"Buổi đã diễn ra?"}
        H2["Lượt: Hoàn tất / Vắng mặt"]
        H3["Thêm phiên bản tiến độ mới<br/>(không ghi đè)"]
        H4["Lưu phiên bản điều chỉnh<br/>+ người sửa, lý do, thời điểm"]
        X["Không cho ghi hoàn tất"]
        E((("Kết thúc")))
    end
    subgraph AD["Admin"]
        S2(("Bắt đầu")) --> A1["Xem lịch tổng mọi giáo viên"]
        A1 --> A2{"Cần điều chỉnh tiến độ? Chấm công bù"}
        A3["Nhập điều chỉnh + lý do"]
    end
    subgraph HV["Học viên"]
        V1["Xem tiến độ do GV ghi nhận"]
    end
    G1 --> H1
    H1 -->|"chưa"| X --> E
    H1 -->|"rồi"| G2 --> H2 --> H3 --> V1 --> E
    A2 -->|"không"| E
    A2 -->|"có"| A3 --> H4 --> V1
```

### FN-04-05 · Đánh giá buổi học — **[KẾ HOẠCH · Đợt 3]** · **[CHƯA CHỐT: OPEN-11]**

- **Use case:** UC-STU-10, UC-STU-11, UC-TEA-09, UC-ADM-17, ST-REVIEW.
- **Mục tiêu:** học viên chấm buổi học đã học; điểm và nhận xét gom vào hồ sơ giáo viên để học viên chọn giáo viên và AMI theo dõi chất lượng (`BR-35`).

```mermaid
flowchart TD
    subgraph GV["Giáo viên (app)"]
        S1(("Bắt đầu")) --> G1["Điểm danh Có mặt<br/>(FN-04-04)"]
        G2["Xem điểm, nhận xét trên hồ sơ của mình<br/>(không thấy tên HV)"]
    end
    subgraph HT["Hệ thống"]
        H1["Lượt → Hoàn tất,<br/>mời HV đánh giá (sau commit)"]
        H2{"Lượt của HV, Hoàn tất,<br/>còn hạn, chưa đánh giá?"}
        H3["Lưu đánh giá (Hiển thị)<br/>tính lại điểm GV"]
        H4["Báo GV có đánh giá mới"]
        H5{"1–2 sao?<br/>(ngưỡng OPEN-11)"}
        H6["Đưa vào danh sách<br/>cần admin xem"]
        X["Từ chối, báo lý do"]
        E((("Kết thúc")))
    end
    subgraph HV["Học viên (app)"]
        V1["Chấm 1–5 sao, chọn tiêu chí,<br/>viết nhận xét (tùy chọn)"]
        V2["Xem hồ sơ GV khi chọn<br/>GV để đặt ca"]
    end
    subgraph AD["Admin"]
        A1["Xem đánh giá kèm tên HV"]
        A2{"Vi phạm / không hợp lệ?"}
        A3["Ẩn nhận xét hoặc loại khỏi điểm<br/>+ lý do (có nhật ký)"]
    end
    G1 --> H1 --> V1 --> H2
    H2 -->|"không"| X --> E
    H2 -->|"có"| H3 --> H4 --> G2
    H3 --> V2
    H3 --> H5
    H5 -->|"không"| E
    H5 -->|"có"| H6 --> A1 --> A2
    A2 -->|"không"| E
    A2 -->|"có"| A3 --> H3
    G2 --> E
```

### FN-05 · Tài chính

Học phí, đợt thu, khoản thu, điều chỉnh và công nợ của học viên.

### FN-05-01 · Lập học phí & đợt thu — **[KẾ HOẠCH · Đợt 3]**

- **Use case:** UC-ADM-10, UC-SYS-06.
- **Mục tiêu:** lập tổng phải thu theo ghi danh, chia đợt (cọc, đợt 1..n, hạn), thêm phí phát sinh có lý do.

```mermaid
flowchart TD
    subgraph KT["Admin (kế toán)"]
        S(("Bắt đầu")) --> K1["Chọn hồ sơ / ghi danh"]
        K1 --> K2["Lập học phí: tổng phải thu"]
        K3["Lập lịch đợt: cọc, đợt 1..n, hạn"]
        K4{"Có phí phát sinh?<br/>(thi lại, học thêm)"}
        K5["Thêm khoản phát sinh + lý do"]
    end
    subgraph HT["Hệ thống"]
        H1["Lưu fee_plan"]
        H2["Lưu installments"]
        H3["Tính lại công nợ (UC-SYS-06)"]
        E((("Kết thúc")))
    end
    subgraph HV["Học viên (app)"]
        V1["Xem học phí, lịch đợt, công nợ"]
    end
    K2 --> H1 --> K3 --> H2 --> K4
    K4 -->|"có"| K5 --> H3
    K4 -->|"không"| H3
    H3 --> V1 --> E
```

### FN-05-02 · Ghi nhận thu & điều chỉnh — **[KẾ HOẠCH · Đợt 3]**

- **Use case:** UC-ADM-10, UC-SYS-06, UC-STU-06.
- **Mục tiêu:** ghi khoản thu có chứng từ; nhập nhầm thì **không xóa** mà tạo bút toán điều chỉnh có lý do (`BR-16`).

```mermaid
flowchart TD
    subgraph KT["Admin (kế toán)"]
        S(("Bắt đầu")) --> K1{"Thao tác?"}
        K2["Nhập khoản thu: số tiền, phương thức,<br/>chứng từ, thời điểm"]
        K3["Chọn khoản thu nhập nhầm,<br/>nhập bút toán điều chỉnh + lý do"]
        K4["Ghi số phải trả trường theo ghi danh"]
        K5["Sửa dữ liệu"]
    end
    subgraph HT["Hệ thống"]
        H1{"Hợp lệ?"}
        H2["Lưu payment hợp lệ + người nhập"]
        H3["Giữ nguyên payment gốc,<br/>lưu adjustment tham chiếu + audit"]
        H4["Tính lại công nợ (UC-SYS-06)"]
        H5["Lưu (chỉ theo dõi)"]
        E((("Kết thúc")))
    end
    subgraph HV["Học viên (app)"]
        V1["Xem khoản đã thu, công nợ"]
    end
    K1 -->|"ghi thu"| K2 --> H1
    H1 -->|"không"| K5 --> K2
    H1 -->|"có"| H2 --> H4
    K1 -->|"điều chỉnh"| K3 --> H3 --> H4
    K1 -->|"phải trả trường"| K4 --> H5 --> E
    H4 --> V1 --> E
```

### FN-06 · Thi & GPLX

Từ khi trường xác nhận hoàn thành khóa đến khi học viên nhận giấy phép lái xe.

### FN-06-01 · Xác nhận hoàn thành khóa — **[KẾ HOẠCH · Đợt 4]**

- **Use case:** UC-ADM-11.
- **Mục tiêu:** xác nhận hoàn thành khóa do **trường** cung cấp là căn cứ xét dự thi; tiến độ GV tự khai không thay thế (`BR-12`).

```mermaid
flowchart TD
    subgraph TR["Trường đối tác"]
        S(("Bắt đầu")) --> T1["Gửi xác nhận hoàn thành khóa<br/>(DAT, kiểm tra kết thúc khóa)"]
        T2["Kiểm tra, gửi lại"]
    end
    subgraph AD["Admin"]
        A1["Nhập / đối chiếu xác nhận"]
        A2{"Khớp ghi danh của học viên?"}
    end
    subgraph HT["Hệ thống"]
        H1["Ghi nhận hoàn thành khóa"]
        H2["Hồ sơ → Hoàn thành khóa<br/>(qua FN-02-03)"]
        H3["Sẵn sàng xếp lịch thi (FN-06-02)"]
        E((("Kết thúc")))
    end
    T1 --> A1 --> A2
    A2 -->|"không"| T2 --> A1
    A2 -->|"có"| H1 --> H2 --> H3 --> E
```

### FN-06-02 · Xếp lịch thi cho học viên — **[KẾ HOẠCH · Đợt 4]** · **[CHƯA CHỐT: OPEN-10]**

- **Use case:** UC-ADM-12, UC-TEA-08, UC-SYS-07.
- **Mục tiêu:** admin (mọi học viên) hoặc GV (học viên trường mình, `BR-27`) xếp học viên vào kỳ thi; thiếu điều kiện thì chỉ admin duyệt ngoại lệ; có lịch là báo và nhắc học viên (`BR-28`).

```mermaid
flowchart TD
    subgraph AD["Admin"]
        S1(("Bắt đầu")) --> A1["Chọn / tạo kỳ thi,<br/>chọn HV + phần thi"]
        A2{"Duyệt ngoại lệ?"}
    end
    subgraph GV["Giáo viên (app)"]
        S2(("Bắt đầu")) --> G1["Chọn / tạo kỳ thi của trường mình,<br/>chọn HV đang ghi danh tại trường"]
    end
    subgraph HT["Hệ thống"]
        H0{"GV Hoạt động?"}
        H1{"HV đã có lịch thi hiệu lực<br/>cùng hạng & phần thi?"}
        H2{"UC-SYS-07: đủ điều kiện?"}
        H3{"Người tạo?"}
        H4["Lưu Chờ admin duyệt"]
        H5["Lưu Đã xếp lịch<br/>+ snapshot điều kiện + người tạo"]
        H6["Đã hủy, báo GV"]
        H7["Sau commit: báo HV,<br/>bắt đầu nhắc (FN-07-02)"]
        X["Từ chối: trùng lịch thi / 403"]
        HN{"HV còn công nợ?<br/>(BR-33)"}
        XN["Chặn: còn nợ, báo số tiền<br/>(không duyệt ngoại lệ)"]
        E((("Kết thúc")))
    end
    subgraph HV["Học viên (app)"]
        V1["Xem lịch thi, nhận nhắc"]
    end
    A1 --> H1
    G1 --> H0
    H0 -->|"chưa"| X
    H0 -->|"rồi"| H1
    H1 -->|"có"| X --> E
    H1 -->|"không"| HN
    HN -->|"còn"| XN --> E
    HN -->|"hết"| H2
    H2 -->|"đủ"| H5
    H2 -->|"thiếu"| H3
    H3 -->|"admin"| A2
    H3 -->|"GV"| H4 --> A2
    A2 -->|"có, kèm lý do"| H5
    A2 -->|"không"| H6 --> E
    H5 --> H7 --> V1 --> E
```

### FN-06-03 · Nhập kết quả & thi lại — **[KẾ HOẠCH · Đợt 4]**

- **Use case:** UC-ADM-12, UC-STU-07.
- **Mục tiêu:** admin nhập kết quả từng phần thi từ dữ liệu trường; còn phần trượt thì chỉ thi lại phần trượt và phát sinh phí thi lại.

```mermaid
flowchart TD
    subgraph TR["Trường đối tác"]
        S(("Bắt đầu")) --> T1["Gửi kết quả thi"]
    end
    subgraph AD["Admin"]
        A1["Nhập Đỗ / Trượt / Vắng<br/>cho từng phần: lý thuyết, mô phỏng,<br/>sa hình, đường trường"]
    end
    subgraph HT["Hệ thống"]
        H1{"Còn phần trượt / vắng?"}
        H2["Tạo nhu cầu thi lại CHỈ phần trượt<br/>+ phí thi lại (FN-05-01)"]
        H3["Kiểm tra thời hạn bảo lưu kết quả"]
        H4["Hồ sơ → Đỗ,<br/>mở theo dõi GPLX (FN-06-04)"]
        H5["Xếp lịch thi lại (FN-06-02)"]
        E((("Kết thúc")))
    end
    subgraph HV["Học viên (app)"]
        V1["Xem kết quả theo phần × lần thi"]
    end
    T1 --> A1 --> H1
    H1 -->|"có"| H2 --> H3 --> H5 --> V1
    H1 -->|"không"| H4 --> V1
    V1 --> E
```

### FN-06-04 · Theo dõi & giao GPLX — **[KẾ HOẠCH · Đợt 4]**

- **Use case:** UC-ADM-13, ST-LICENSE.
- **Mục tiêu:** theo dõi các mốc `Đỗ → Chờ cấp → Trường đã nhận bằng → Đã giao học viên`, ghi người giao, ngày, hình thức.

```mermaid
flowchart TD
    subgraph HT["Hệ thống"]
        S(("Bắt đầu")) --> H1["Mở theo dõi GPLX: Chờ cấp"]
        H2["GPLX: Trường đã nhận bằng"]
        H3["GPLX: Đã giao,<br/>hồ sơ → Đã giao bằng"]
        E((("Kết thúc")))
    end
    subgraph TR["Trường đối tác"]
        T1["Báo đã nhận bằng từ cơ quan cấp"]
    end
    subgraph AD["Admin"]
        A1["Cập nhật mốc đã nhận bằng"]
        A2["Hẹn và giao bằng cho học viên:<br/>người giao, ngày, hình thức"]
    end
    subgraph HV["Học viên (app)"]
        V1["Xem mốc GPLX"]
        V2["Nhận bằng"]
    end
    H1 --> V1
    H1 --> T1 --> A1 --> H2 --> A2 --> V2 --> H3 --> E
```

### FN-07 · Thông báo & nhắc lịch

Hạ tầng thông báo dùng chung cho mọi chức năng và bộ nhắc lịch tự động.

### FN-07-01 · Gửi thông báo — **[KẾ HOẠCH · Đợt 2]**

- **Use case:** UC-SYS-03, UC-SYS-09, UC-STU-08, UC-TEA-07.
- **Mục tiêu:** chỉ gửi sau khi dữ liệu đã commit (`BR-13`), không gửi trùng khi job chạy lại (`BR-14`); push chỉ gửi khi bật cờ, nội dung không nhạy cảm (`BR-26`).

```mermaid
flowchart TD
    subgraph NV["Chức năng nghiệp vụ"]
        S(("Bắt đầu")) --> U1["Thay đổi dữ liệu + tạo bản ghi<br/>thông báo trong transaction"]
    end
    subgraph HT["Hệ thống (queue)"]
        H1{"COMMIT thành công?"}
        H2["Dispatch job (afterCommit)"]
        H3["Hiển thị trong hệ thống<br/>+ gửi email (khóa = notification_id)"]
        H4{"Gửi lỗi?"}
        H5["Retry có giới hạn,<br/>không tạo bản ghi mới"]
        H6{"Cờ bật push?"}
        H7["Gửi push tới mọi token còn hiệu lực<br/>(xóa token lỗi)"]
        X["Không gửi gì"]
        E((("Kết thúc")))
    end
    subgraph ND["Học viên / Giáo viên (app)"]
        V1["Xem danh sách thông báo,<br/>đánh dấu đã đọc"]
    end
    U1 --> H1
    H1 -->|"không"| X --> E
    H1 -->|"có"| H2 --> H3 --> H4
    H4 -->|"có"| H5 --> H3
    H4 -->|"không"| H6
    H6 -->|"bật"| H7 --> V1
    H6 -->|"tắt"| V1
    V1 --> E
```

### FN-07-02 · Nhắc lịch học / thi — **[KẾ HOẠCH · Đợt 2: lịch học]**, **[KẾ HOẠCH · Đợt 4: lịch thi]**

- **Use case:** UC-SYS-04.
- **Mục tiêu:** scheduler (múi giờ `Asia/Ho_Chi_Minh`) nhắc lượt đặt `Xác nhận` và lịch thi `Đã xếp lịch` theo mốc; mỗi (mục, mốc) chỉ gửi một lần.

```mermaid
flowchart TD
    subgraph SC["Scheduler"]
        S(("Bắt đầu")) --> C1["Chạy định kỳ (vd. 15 phút)"]
        C1 --> C2["Tìm lượt đặt Xác nhận / lịch thi Đã xếp lịch<br/>chạm mốc nhắc (vd. D-7, D-3, D-1)"]
        C3{"Còn mục cần xét?"}
    end
    subgraph HT["Hệ thống"]
        H1{"Đã gửi (mục, mốc, ngày)?<br/>Đã hủy? Đã qua ngày?"}
        H2["Ghi khóa chống trùng (unique)"]
        H3["Tạo thông báo nhắc:<br/>ngày giờ, địa điểm, giấy tờ cần mang"]
        H4["Gửi qua FN-07-01"]
        E((("Kết thúc lượt chạy")))
    end
    subgraph HV["Học viên (app + email)"]
        V1["Nhận nhắc"]
    end
    C2 --> C3
    C3 -->|"không"| E
    C3 -->|"có"| H1
    H1 -->|"rồi / không còn hiệu lực"| C3
    H1 -->|"chưa"| H2 --> H3 --> H4 --> V1 --> C3
```

### FN-08 · Quản trị hệ thống

Tài khoản admin, vai trò, nhật ký bất biến và kiểm soát truy cập dùng chung.

### FN-08-01 · Tài khoản & vai trò admin — **[ĐÃ LÀM: CRUD tài khoản]**, **[KẾ HOẠCH · Đợt 1: vai trò]**

- **Use case:** UC-ADM-15.
- **Mục tiêu:** quản trị tạo/sửa/vô hiệu tài khoản admin; vai trò (Quản trị, Tư vấn, Kế toán) giới hạn chức năng tài chính và ngoại lệ dự thi.

```mermaid
flowchart TD
    subgraph QT["Admin (quản trị)"]
        S1(("Bắt đầu")) --> Q1{"Thao tác?"}
        Q2["Tạo / sửa tài khoản admin"]
        Q3["Gán vai trò (Đợt 1)"]
        Q4["Vô hiệu tài khoản"]
        Q5["Sửa dữ liệu"]
    end
    subgraph HT["Hệ thống"]
        H1{"Hợp lệ? email không trùng"}
        H2["Lưu tài khoản / vai trò"]
        H3["is_active = false"]
        H4{"Đăng nhập: đúng mật khẩu<br/>và is_active?"}
        H5["Vào admin theo quyền của vai trò"]
        X["Từ chối đăng nhập"]
        E((("Kết thúc")))
    end
    subgraph NV["Nhân viên admin"]
        S2(("Bắt đầu")) --> N1["Đăng nhập /admin"]
    end
    Q1 -->|"tạo / sửa"| Q2 --> H1
    Q1 -->|"vai trò"| Q3 --> H1
    H1 -->|"không"| Q5 --> Q2
    H1 -->|"có"| H2 --> E
    Q1 -->|"vô hiệu"| Q4 --> H3 --> E
    N1 --> H4
    H4 -->|"không"| X --> E
    H4 -->|"có"| H5 --> E
```

### FN-08-02 · Nhật ký & kiểm soát truy cập — **[ĐÃ LÀM: nhật ký lead]**, **[KẾ HOẠCH · Đợt 1]**

- **Use case:** UC-SYS-02, UC-SYS-08.
- **Mục tiêu:** mỗi yêu cầu từ app đi qua đủ các lớp kiểm tra (`BR-20`, `BR-25`, `BR-30`); mọi thay đổi nghiệp vụ ghi nhật ký bất biến, không chứa mật khẩu hay dữ liệu nhạy cảm (`BR-02`, `BR-21`).

```mermaid
flowchart TD
    subgraph APP["App AMI (chế độ HV / GV)"]
        S(("Bắt đầu")) --> P1["Gọi API /v1"]
        P2["Nhận kết quả / mã lỗi"]
    end
    subgraph HT["Hệ thống"]
        H1{"API key hợp lệ?"}
        H2{"Token hợp lệ,<br/>tài khoản không bị khóa?"}
        H3{"Loại token khớp API?<br/>(HV ↔ GV, BR-25)"}
        H4{"GV đã được duyệt?<br/>(chỉ API nghiệp vụ GV)"}
        H5{"Dữ liệu thuộc chủ sở hữu?"}
        H6["Xử lý nghiệp vụ"]
        H7["Ghi nhật ký bất biến<br/>(không sửa / xóa, không dữ liệu nhạy cảm)"]
        X1["401"]
        X2["403 / 403 teacher_not_approved"]
        X3["404 (không lộ sự tồn tại)"]
        E((("Kết thúc")))
    end
    P1 --> H1
    H1 -->|"không"| X1
    H1 -->|"có"| H2
    H2 -->|"không"| X1
    H2 -->|"có"| H3
    H3 -->|"không"| X2
    H3 -->|"có"| H4
    H4 -->|"chưa"| X2
    H4 -->|"rồi / không áp dụng"| H5
    H5 -->|"không"| X3
    H5 -->|"có"| H6 --> H7 --> P2
    X1 & X2 & X3 --> P2
    P2 --> E
```

---

## 16. Lịch sử thay đổi

| Ngày | Nội dung |
| --- | --- |
| 10/12/2026 | Tạo tài liệu từ kế hoạch 09/12/2026 và đối chiếu mã nguồn (lead pipeline, hồ sơ tối thiểu, địa chỉ 34 tỉnh). |
| 10/12/2026 | Đổi kênh: học viên và giáo viên dùng app (MVP xây cả hai), bỏ web giáo viên. Thêm UC-SYS-09 (token thiết bị & push), UC-TEA-07, BR-25, BR-26, OPEN-9. |
| 10/12/2026 | Giáo viên đăng nhập được ngay sau khi tự đăng ký; phải được admin duyệt mới tạo lịch học, lịch thi (UC-TEA-01/02 viết lại, chốt chặn ở UC-TEA-03/08, ST-TEACHER thêm gửi lại sau từ chối, UC-SYS-08, BR-30). |
| 10/12/2026 | Bỏ học viên tự đăng ký (UC-STU-01 đã bỏ): admin tạo tài khoản từ lead/hồ sơ (UC-ADM-03, UC-ADM-05), ST-ACCOUNT chỉ còn Hoạt động/Bị khóa; thêm UC-STU-09 (học viên cập nhật hồ sơ), `profile_changes`, BR-29; sửa BR-06, BR-07, OPEN-1, ma trận quyền. |
| 10/12/2026 | Bổ sung lịch thi cho học viên: admin hoặc giáo viên tạo (UC-TEA-08, UC-ADM-12 cập nhật), máy trạng thái ST-EXAM-REG, nhắc gần ngày thi (UC-SYS-04), bảng `exam_registrations`/`exam_reminders`, ma trận quyền, BR-27, BR-28, OPEN-10. |
| 10/12/2026 | Thêm mục 15: biểu đồ phân rã chức năng (BFD) gồm 8 nhóm `FN-01`…`FN-08`, 25 chức năng lá, mỗi chức năng lá có biểu đồ hoạt động theo làn tác nhân; lịch sử thay đổi chuyển sang mục 16. |
| 10/12/2026 | Chốt một phần OPEN-1: học viên và giáo viên đăng nhập bằng email hoặc SĐT (thêm BR-31; cập nhật UC-ADM-03/05, UC-STU-02/09, UC-TEA-02, BR-29, biểu đồ FN liên quan). Phần "học viên tự sửa trường nào" vẫn mở. |
| 10/12/2026 | Chốt OPEN-2: học viên chọn giáo viên trong số giáo viên đã tạo ca vào buổi học đó, không phân công cố định (thêm BR-32; cập nhật UC-STU-04, FN-04-02). |
| 10/12/2026 | Chốt OPEN-5: còn công nợ thì chặn xếp lịch thi, không chặn đặt ca học (thêm BR-33; cập nhật UC-SYS-07, UC-ADM-10/12, UC-TEA-08, UC-STU-04, FN-04-02, FN-06-02). Chốt OPEN-6: admin đặt mật khẩu đầu tiên và đặt lại, học viên tự đổi sau khi đăng nhập (mở rộng BR-21; cập nhật UC-ADM-03/05, UC-STU-02). |
| 11/12/2026 | Chốt một phần OPEN-9: một app AMI, hai chế độ học viên và giáo viên (thêm BR-34; cập nhật tác nhân, sơ đồ bối cảnh, ranh giới MVP, mục 7–8, UC-TEA-02, UC-SYS-09, FN-08-02). Công nghệ app, đội làm app, tài khoản store, push, phiên bản tối thiểu vẫn mở. |
| 15/12/2026 | Thêm đánh giá buổi học (đã chốt: học viên đánh giá, chất lượng hiển thị trên hồ sơ giáo viên): UC-STU-10, UC-STU-11, UC-TEA-09, UC-ADM-17, ST-REVIEW, FN-04-05, BR-35, OPEN-11; cập nhật sơ đồ use case, mô hình dữ liệu (`lesson_reviews`), ma trận quyền, truy vết. Chi tiết hạn, tiêu chí, ngưỡng còn mở (OPEN-11). |
