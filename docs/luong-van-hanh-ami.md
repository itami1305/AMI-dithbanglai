# Luồng vận hành AMI (từ khách hỏi học đến giao GPLX)

> **Ngày lập:** 15/12/2026
> **Căn cứ:** [Kế hoạch triển khai](ke-hoach-trien-khai-nghiep-vu-ami.md) (nguồn quyết định), [Đặc tả use case](dac-ta-luong-nghiep-vu-ami.md), [Luồng hệ thống Protek](luong-he-thong-protek.txt) (tham khảo), mã nguồn ngày 15/12/2026.
> **Mục đích:** để đội AMI biết ai làm gì ở từng bước khi vận hành, phần mềm hỗ trợ đến đâu, phần nào còn phải chốt.
> **Khi mâu thuẫn:** kế hoạch triển khai thắng tài liệu này. Mục ghi **ĐỀ XUẤT** chưa phải quyết định.
> Chỉ tham khảo quy trình của Protek, không sao chép giao diện hay mã nguồn.

---

## 0. Cách đọc

Mỗi bước có hai cột ghi chú bên phải.

**Cột "Nguồn"**

| Nhãn | Nghĩa |
| --- | --- |
| `Protek Lx` | Lấy theo luồng x của Protek, giữ nguyên ý. |
| `Protek Lx (đổi)` | Lấy từ luồng x của Protek nhưng đã sửa cho mô hình AMI. Chỗ khác ghi ngay trong bước. |
| `AMI` | Riêng AMI. Protek không có vì Protek là phần mềm của trung tâm đào tạo. |

**Cột "Trạng thái"**

| Nhãn | Nghĩa |
| --- | --- |
| `ĐÃ LÀM` | Phần mềm đã có. |
| `ĐỢT n` | Đã chốt trong kế hoạch, sẽ làm ở đợt n. |
| `ĐỀ XUẤT` | Chưa có trong kế hoạch. Đề xuất (thường từ Protek), AMI cần duyệt. |
| `CHƯA CHỐT Qn` | Phụ thuộc câu hỏi Qn ở [mục 6](#6-câu-hỏi-ami-cần-chốt). Không tự quyết. |
| `LÀM TAY` | Làm ngoài phần mềm (điện thoại, Zalo, giấy, Excel), phần mềm chỉ ghi kết quả hoặc chưa ghi. |

---

## 1. AMI khác Protek ở đâu

Protek là phần mềm cho **một trung tâm đào tạo**: trung tâm tự dạy, tự quản lý xe, sân, giáo viên và tự làm việc với Sở.

AMI là **bên trung gian**: tìm và tư vấn học viên, chọn trường đối tác phù hợp, thu học phí, theo dõi hành trình học viên đến khi nhận bằng. Việc dạy và tổ chức thi do **trường đối tác** làm. Giáo viên trên AMI là giáo viên của trường.

| Mảng việc | AMI làm | Trường đối tác làm | Protek (để so sánh) |
| --- | --- | --- | --- |
| Tìm khách, tư vấn, chốt | Có | — | Trung tâm làm |
| Chọn trường cho học viên | Có | — | Không có (chỉ một trung tâm) |
| Nhận hồ sơ, giấy tờ | Có (thu và kiểm) | Nhận lại từ AMI (Q3) | Trung tâm làm |
| Nộp hồ sơ lên Sở | — | Có (Q3) | Trung tâm làm |
| Thu học phí, công nợ | Có | — (Q1) | Trung tâm làm |
| Trả tiền cho trường | Có (Q1) | Nhận | Không có |
| Mở khóa, lớp, xe, sân | — | Có | Trung tâm làm |
| Lịch học, đặt ca | Có, qua app (giáo viên của trường khai ca) | Giáo viên dạy | Trung tâm làm |
| DAT, cabin, chạy chip, thi tốt nghiệp | Chỉ nhận kết quả | Có | Trung tâm làm |
| Đăng ký sát hạch | Theo dõi, báo và nhắc học viên | Có | Trung tâm làm |
| Kết quả thi | Nhập lại từ trường | Có | Trung tâm làm |
| Nhận bằng từ Sở, giao học viên | Theo dõi, có thể giao (Q3) | Nhận bằng | Trung tâm làm |

---

## 2. Tác nhân

| # | Tác nhân | Việc chính | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Quản trị AMI | Cài đặt, danh mục, tài khoản, vai trò, nhật ký, duyệt ngoại lệ | Protek L1 | Tài khoản `ĐÃ LÀM`, vai trò `ĐỢT 1` |
| 2 | Tư vấn tuyển sinh | Chăm sóc khách, chọn trường, chốt, tạo hồ sơ | Protek A.3 | `ĐÃ LÀM` (chưa tách quyền) |
| 3 | Kế toán | Học phí, thu tiền, điều chỉnh, công nợ, tiền phải trả trường | Protek A.6 | `ĐỢT 3` |
| 4 | Nhân viên hồ sơ | Giấy tờ, ghi danh, bàn giao hồ sơ cho trường, kết quả thi, GPLX | Protek A.4 (đổi) | `ĐỀ XUẤT`: kế hoạch chỉ có 3 vai trò (quản trị, tư vấn, kế toán) |
| 5 | Giáo viên (của trường đối tác) | Tự đăng ký trên app, khai ca, xác nhận lượt đặt, điểm danh, tạo lịch thi cho học viên trường mình | Protek A.7 (đổi): Protek do trung tâm tạo tài khoản | `ĐỢT 1–4` |
| 6 | Học viên | Dùng app: xem tiến độ, đặt ca, xem học phí, lịch thi, kết quả, GPLX | Protek A.9 (đổi): đăng nhập khác, xem mục 5 | `ĐỢT 1–4` |
| 7 | Khách tư vấn | Để lại liên hệ qua website hoặc app | Protek A.8 | `ĐÃ LÀM` |
| 8 | Trường đối tác | Dạy, đăng ký sát hạch, gửi kết quả, xác minh giáo viên. Không có tài khoản trong MVP | AMI | `LÀM TAY` |
| 9 | Hệ thống | Kiểm trùng, nhật ký, thông báo, nhắc lịch, tính công nợ | Protek | Một phần `ĐÃ LÀM` |

Không áp dụng cho AMI: Điều phối đào tạo, Nơi tiếp nhận/Sở, Nhà cung cấp DAT, Super admin nhiều chi nhánh của Protek (xem [mục 4](#4-phần-của-protek-ami-không-làm)).

---

## 3. Luồng tổng thể

| # | Ai | Việc | Luồng chi tiết | Nguồn |
| --- | --- | --- | --- | --- |
| 1 | Khách | Hỏi học qua website, app, điện thoại, Zalo, Facebook | L3 | Protek B.1 |
| 2 | Tư vấn | Ghi khách, chăm sóc, hẹn | L3 | Protek L2 |
| 3 | Tư vấn | Tư vấn hạng, gói, **chọn trường** phù hợp | L4 | AMI |
| 4 | Tư vấn | Chốt, tạo hồ sơ học viên, cấp tài khoản app | L5 | Protek L4 (đổi) |
| 5 | NV hồ sơ | Nhận giấy tờ, giấy khám sức khỏe | L6 | Protek L5 |
| 6 | NV hồ sơ | Ghi danh học viên vào khóa của trường | L7 | AMI |
| 7 | Kế toán | Lập học phí, đợt thu, ghi nhận tiền | L10 | Protek L17 (đổi) |
| 8 | NV hồ sơ | Bàn giao hồ sơ cho trường | L8 | Protek L7 (đổi) |
| 9 | Giáo viên, học viên | Khai ca, đặt ca, học, điểm danh | L14–L15 | Protek L11 (đổi) |
| 9b | Học viên | Đánh giá buổi học; điểm hiện trên hồ sơ giáo viên | L15b | AMI |
| 10 | Trường → AMI | Xác nhận hoàn thành khóa | L16 | AMI |
| 11 | Admin / giáo viên | Xếp lịch thi cho học viên, báo và nhắc | L17 | Protek L15 (đổi) |
| 12 | Trường → AMI | Gửi kết quả thi; thi lại nếu trượt | L18 | Protek L16 (đổi) |
| 13 | NV hồ sơ | Theo dõi GPLX, giao bằng | L19 | Protek L18 (đổi) |
| 14 | Kế toán | Đối soát, trả tiền cho trường | L11 | AMI |

### Trạng thái hồ sơ học viên

Theo đặc tả AMI (`ST-STUDENT`), so với 13 trạng thái của Protek:

| # | Trạng thái AMI | Gần với trạng thái Protek | Ghi chú |
| --- | --- | --- | --- |
| 1 | Mới | — | Vừa chuyển từ khách tư vấn. `ĐÃ LÀM` (hiện chỉ có trạng thái này) |
| 2 | Chờ đủ giấy tờ | Chờ KSK, Đã KSK | AMI coi giấy khám sức khỏe là một loại giấy tờ có hạn |
| 3 | Đã ghi danh khóa | Đã nộp hồ sơ | Ghi danh vào khóa của trường |
| 4 | Đang học | Đang học | |
| 5 | Bảo lưu | — | Protek không có |
| 6 | Hoàn thành khóa | Đã đỗ tốt nghiệp | Do trường xác nhận |
| 7 | Chờ thi | Đủ điều kiện thi, Đã đăng ký sát hạch | |
| 8 | Đang thi | Chờ thi lại | Lặp khi trượt phần |
| 9 | Đỗ | Đã đỗ sát hạch | |
| 10 | Chờ cấp bằng | Đã nhận GPLX về | |
| 11 | Đã giao bằng | Hoàn tất | |
| 12 | Hủy / Bỏ học | Ngừng học | Bắt buộc lý do, xử lý công nợ (Q2) |

**Quy tắc chuyển trạng thái** (`BR-15`): thiếu điều kiện thì **cảnh báo**. Admin được duyệt ngoại lệ nếu ghi lý do; phần mềm lưu người duyệt, thời điểm và điều kiện còn thiếu. Protek có công tắc "chặn" hoặc "chỉ cảnh báo"; AMI đã chọn cảnh báo.
**Ngoại lệ duy nhất:** còn nợ học phí thì **chặn cứng** việc xếp lịch thi (`BR-33`). Protek chỉ nhắc, không chặn.

---

## 4. Luồng chi tiết

### PHẦN I. THIẾT LẬP

#### L1. Thiết lập AMI (làm một lần, cập nhật khi cần)

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Quản trị | Thông tin AMI: tên, SĐT, Zalo, địa chỉ, nội dung website | Protek L1.1 | `ĐÃ LÀM` (cài đặt website) |
| 2 | Quản trị | Danh mục hạng GPLX, khóa học và gói học AMI bán, giá | Protek L1.3 | `ĐÃ LÀM` (dùng cho website). Chưa có tuổi tối thiểu, định mức buổi theo gói |
| 3 | Quản trị | Danh mục loại giấy tờ: bắt buộc hay không, có hạn hay không, áp dụng hạng nào | Protek L1.3 | `ĐỢT 1` (đặc tả có danh sách cố định: CCCD, ảnh, giấy khám, GPLX cũ). Cấu hình được theo hạng: `ĐỀ XUẤT` |
| 4 | Quản trị | Danh mục lý do mất khách, nguồn khách | Protek L2.8 | `ĐỀ XUẤT` (hiện lý do mất là chữ tự do) |
| 5 | Quản trị | Tạo tài khoản nhân viên, gán vai trò | Protek L1.7 | Tài khoản `ĐÃ LÀM`; vai trò `ĐỢT 1` |
| 6 | Nhân viên | Đăng nhập; sai nhiều lần thì bị khóa tạm | Protek L1.8 | `ĐÃ LÀM` (tối đa 5 lần mỗi phút, có ghi nhật ký đăng nhập). Khóa tài khoản đến khi quản trị mở: `ĐỀ XUẤT` |
| 7 | Quản trị | Bắt nhân viên đổi mật khẩu tạm ở lần đầu | Protek L1.8 | `ĐỀ XUẤT` |

#### L2. Trường đối tác

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Trường | Đăng ký làm đối tác qua website | AMI | `ĐÃ LÀM` |
| 2 | Quản trị | Duyệt trường; hoặc nhập danh sách trường từ tệp | AMI | `ĐÃ LÀM` |
| 3 | Quản trị | Ghi thông tin: loại (đào tạo, sát hạch, cả hai), địa chỉ, giấy phép, trạng thái hợp tác | AMI | `ĐÃ LÀM` |
| 4 | Quản trị | Ghi hạng được đào tạo, đầu mối liên hệ | AMI | `ĐỢT 1` |
| 5 | Quản trị + Trường | Ký thỏa thuận hợp tác: giá trường thu, phần AMI giữ, cách trả tiền | AMI | `LÀM TAY`, `CHƯA CHỐT Q1` |
| 6 | Quản trị + Trường | Ký thỏa thuận chia sẻ dữ liệu học viên và giáo viên | AMI | `CHƯA CHỐT Q6` (OPEN-7) |
| 7 | Quản trị | Ghi các khóa sắp khai giảng của trường: hạng, ngày khai giảng, chỗ còn nhận, giá | AMI | `ĐỀ XUẤT`: cần cho bước chọn trường (L4) |
| 8 | Quản trị | Ghi lịch sát hạch của trường | AMI | `ĐÃ LÀM` (lịch thi công khai) |

---

### PHẦN II. TUYỂN SINH

#### L3. Khách tư vấn

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Khách | Gửi đăng ký trên website hoặc app | Protek L2.1 | `ĐÃ LÀM` |
| 2 | Tư vấn | Thêm khách bằng tay (gọi điện, đến trực tiếp): họ tên, SĐT, email, hạng quan tâm, tỉnh/phường, người phụ trách | Protek L2.2 | `ĐÃ LÀM` |
| 3 | Hệ thống | Chuẩn hóa SĐT, báo khách trùng SĐT | Protek L4.3 | `ĐÃ LÀM` |
| 4 | Quản lý | Chia khách cho tư vấn viên | Protek L2.3 | `ĐÃ LÀM` |
| | | – Tư vấn viên chỉ thấy khách mình và khách chưa ai nhận | Protek L2.3 | `ĐỢT 1` |
| 5 | Tư vấn | Lọc nhanh: quá hạn hẹn, hẹn hôm nay, chưa hẹn | Protek L2.4 | `ĐỀ XUẤT` |
| 6 | Tư vấn | Liên hệ, ghi lần chăm sóc và ghi chú. Ghi chú không sửa, không xóa | Protek L2.5 | `ĐÃ LÀM` |
| 7 | Tư vấn | Đặt hẹn lần sau | Protek L2.6 | `ĐÃ LÀM` (chọn ngày giờ). Nút hẹn nhanh (mai 9:00, 3 ngày, 1 tuần): `ĐỀ XUẤT` |
| 8 | Hệ thống | Nhắc tư vấn viên khi tới giờ hẹn | Protek L22 | `ĐỢT 1` |
| 9 | Tư vấn | Chuyển giai đoạn: Mới → Đang tư vấn → Hẹn gặp → Đã chốt / Thất bại | Protek L2.7 (đổi): AMI có 5 trạng thái | `ĐÃ LÀM` |
| | | – Hẹn gặp: bắt buộc thời gian hẹn | | `ĐÃ LÀM` |
| | | – Thất bại: bắt buộc lý do. Chọn từ danh mục: `ĐỀ XUẤT` (Protek L2.8) | | `ĐÃ LÀM` |
| 10 | Tư vấn | Nhập nhiều khách từ Excel | Protek L2.2 | Ngoài MVP |
| 11 | Quản lý | Gộp khách trùng | AMI | `ĐỢT 1` |
| 12 | Quản lý | Báo cáo: phễu tư vấn, tỉ lệ chốt theo nguồn và tư vấn viên, lý do mất khách, thời gian từ lúc hỏi đến lúc chốt | Protek L2.9 | `ĐỀ XUẤT` |

#### L4. Tư vấn chọn trường

Protek không có bước này. Đây là giá trị chính của AMI, nhưng **đặc tả chưa có luồng chi tiết**.

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Tư vấn | Hỏi nhu cầu: hạng, khu vực, thời gian học, ngân sách, số tự động hay số sàn | AMI | `LÀM TAY` |
| 2 | Tư vấn | Lọc trường đối tác theo hạng, tỉnh/phường, khóa sắp khai giảng, chỗ còn, giá | AMI | `ĐỀ XUẤT` (cần dữ liệu L2.7) |
| 3 | Tư vấn | Báo khách 1–3 lựa chọn, ghi lựa chọn vào lần chăm sóc | AMI | `ĐỀ XUẤT` |
| 4 | Tư vấn | Ghi trường và gói khách chọn vào hồ sơ khách | AMI | Khách đăng ký từ trang trường thì đã lưu trường (`ĐÃ LÀM`). Tư vấn chọn hoặc đổi trường, gói trong admin: `ĐỀ XUẤT` |

#### L5. Chốt khách, tạo hồ sơ và tài khoản app

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Tư vấn | Khách ở trạng thái Đã chốt: bấm "Chuyển hồ sơ" | Protek L2.8 | `ĐÃ LÀM` |
| 2 | Hệ thống | Chặn khi đã có hồ sơ trùng SĐT hoặc email | Protek L4.3 | `ĐÃ LÀM` |
| | | – Trùng theo CCCD, họ tên + ngày sinh | Protek L4.3 | `ĐỀ XUẤT` (hồ sơ chưa có CCCD, ngày sinh) |
| | | – Học viên cũ học thêm hạng: mở hồ sơ cũ, ghi danh hạng mới, không tạo hồ sơ mới | Protek L4.3 | `ĐỢT 1` (một hồ sơ nhiều ghi danh) |
| 3 | Hệ thống | Tạo hồ sơ, chép thông tin liên hệ, khóa trạng thái khách. Khách tư vấn không bị xóa | AMI | `ĐÃ LÀM` |
| 4 | Tư vấn | Tạo hồ sơ trực tiếp, không qua khách tư vấn | Protek L4 | `ĐỢT 1` |
| 5 | Tư vấn | Tích "Tạo tài khoản app": đặt mật khẩu đầu tiên. Học viên đăng nhập bằng SĐT hoặc email | Protek L20.1 (đổi): Protek đăng nhập bằng CCCD + SĐT, không mật khẩu | `ĐỢT 1` |
| 6 | Tư vấn | Báo học viên thông tin đăng nhập qua kênh riêng. Không gửi mật khẩu qua thông báo tự động | AMI | `ĐỢT 1` |
| 7 | Học viên | Ký phiếu tiếp nhận, đồng ý cho AMI xử lý dữ liệu cá nhân và chia sẻ cho trường | Protek L4.6 (đổi) | `CHƯA CHỐT Q6`: nội dung đồng ý chưa có |

---

### PHẦN III. HỒ SƠ

#### L6. Giấy tờ và khám sức khỏe

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | NV hồ sơ | Bổ sung thông tin hồ sơ: ngày sinh, CCCD, địa chỉ, GPLX đang có (nếu nâng hạng) | Protek L4.4–4.5 | `ĐỢT 1` |
| | | – Quét ảnh CCCD để tự điền | Protek L4.2 | `ĐỀ XUẤT` |
| 2 | Học viên | Tải ảnh giấy tờ lên app, chờ AMI xác nhận | AMI | `ĐỢT 1` |
| 3 | NV hồ sơ | Tải tệp vào đúng loại giấy, đánh dấu đã kiểm bản gốc | Protek L5.2 | `ĐỢT 1` (tải tệp, xác nhận). "Đã kiểm bản gốc": `ĐỀ XUẤT` |
| 4 | NV hồ sơ | Ghi giấy khám sức khỏe: ngày khám, nơi khám, kết quả, hạn | Protek L5.3 | `ĐỢT 1`, dạng giấy tờ có hạn |
| | | – Giấy khám không đạt: xử lý thế nào | Protek E.4 | `CHƯA CHỐT Q12` |
| 5 | Hệ thống | Giấy tờ: Thiếu → Đủ → Hết hạn. Cập nhật danh sách giấy tờ còn thiếu | Protek L5.4 | `ĐỢT 1` |
| 6 | Hệ thống | Lưu CCCD và ảnh ở vùng riêng tư, chỉ người có quyền xem | AMI | `ĐỢT 1` |
| 7 | Hệ thống | Nhắc việc: thiếu giấy bắt buộc, giấy sắp hết hạn | Protek L5.5 | `ĐỀ XUẤT` (xem L22) |
| 8 | Học viên | Tự sửa một số thông tin trên app; mọi thay đổi lưu lịch sử | AMI. Protek không cho học viên tự sửa (L20.5) | `ĐỢT 1`, trường nào được sửa: `CHƯA CHỐT Q5` |

#### L7. Ghi danh vào khóa của trường

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | NV hồ sơ | Ghi danh: trường, hạng, mã khóa của trường, ngày khai giảng, bế giảng, gói AMI đã bán | Protek L8.4 (đổi): Protek xếp vào lớp của chính trung tâm | `ĐỢT 1` |
| 2 | Hệ thống | Mỗi hồ sơ tối đa một ghi danh hiệu lực cho mỗi hạng | AMI | `ĐỢT 1` |
| 3 | Hệ thống | Cảnh báo khi thiếu điều kiện: sai hạng, chưa đủ tuổi, thiếu giấy tờ | Protek L8.4, B (điều kiện) | `ĐỢT 1` (giấy tờ). Tuổi tối thiểu theo hạng: `ĐỀ XUẤT` |
| 4 | NV hồ sơ | Hồ sơ → Đã ghi danh khóa, rồi → Đang học khi khai giảng | Protek L8.6 | `ĐỢT 1`. Tự chuyển theo ngày khai giảng hay bấm tay: `CHƯA CHỐT Q13` |
| 5 | NV hồ sơ | Bảo lưu, mở lại | AMI | `ĐỢT 1` |
| 6 | NV hồ sơ | Chuyển trường: kết thúc ghi danh cũ, tạo ghi danh mới, giữ lịch sử | Protek L8.4 (chuyển lớp) | `ĐỢT 1`. Tiền xử lý thế nào: `CHƯA CHỐT Q2` |

#### L8. Bàn giao hồ sơ cho trường theo đợt

Đặc tả AMI **chưa có** luồng này. Đề xuất lấy khung "Gửi hồ sơ" của Protek, thay nơi nhận là trường đối tác.

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | NV hồ sơ | Xem danh sách "đủ giấy tờ, đã ghi danh, chưa bàn giao" theo từng trường | Protek L7.1 | `ĐỀ XUẤT` |
| 2 | NV hồ sơ | Tạo đợt bàn giao: trường, ngày, người mang | Protek L7.2 | `ĐỀ XUẤT` |
| 3 | NV hồ sơ | Thêm hồ sơ vào đợt; hồ sơ thiếu giấy bị bỏ qua và báo lý do | Protek L7.3 | `ĐỀ XUẤT` |
| 4 | NV hồ sơ | In biên bản giao nhận, xuất Excel | Protek L7.4 | `ĐỀ XUẤT` |
| 5 | NV hồ sơ | Bấm "Đã giao", khóa danh sách | Protek L7.5 | `ĐỀ XUẤT` |
| 6 | Trường | Nhận đủ, hoặc trả lại một số hồ sơ kèm lý do | Protek L7.6 | `LÀM TAY` |
| 7 | NV hồ sơ | Ghi kết quả từng hồ sơ; bổ sung và gửi lại hồ sơ bị trả | Protek L7.6 | `ĐỀ XUẤT` |
| 8 | Hệ thống | Đợt quá 5 ngày chưa có phản hồi: nhắc | Protek L7.5 | `ĐỀ XUẤT` |

Chỉ cần luồng này nếu AMI giữ hồ sơ giấy rồi giao cho trường (`CHƯA CHỐT Q3`).

#### L9. Chuyển trạng thái, bỏ học

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | NV hồ sơ | Mở hồ sơ, chọn trạng thái mới | Protek L6.1 | `ĐỢT 1` |
| 2 | Hệ thống | Hiện các điều kiện còn thiếu (cảnh báo) | Protek L6.2 | `ĐỢT 1` |
| 3 | Quản trị | Duyệt ngoại lệ, bắt buộc lý do | Protek L6.2 | `ĐỢT 1` |
| 4 | Hệ thống | Trạng thái gắn với kỳ thi (Chờ thi, Đang thi) do phần mềm tự chuyển, không chọn tay | Protek L6.2 | `ĐỀ XUẤT` |
| 5 | NV hồ sơ | Học viên bỏ học → Hủy / Bỏ học, bắt buộc lý do | Protek L6.3 | `ĐỢT 1`. Công nợ và hoàn tiền: `CHƯA CHỐT Q2` |
| 6 | Hệ thống | Ghi lịch sử trạng thái, không sửa, không xóa | Protek L6.4 | `ĐỢT 1` |

---

### PHẦN IV. TÀI CHÍNH

#### L10. Học phí và thu tiền học viên

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Kế toán | Lập học phí theo ghi danh | Protek L17.1 | `ĐỢT 3` |
| | | – Protek tự lấy học phí mặc định của hạng; AMI lấy theo gói đã bán: `ĐỀ XUẤT` | Protek L17.1 (đổi) | |
| 2 | Kế toán | Lập lịch thu: cọc, các đợt, hạn đóng | AMI | `ĐỢT 3` |
| 3 | Kế toán | Thêm phí phát sinh: thi lại, học thêm, có lý do | Protek L16.5 | `ĐỢT 3` |
| 4 | Học viên | Đóng tiền mặt hoặc chuyển khoản | Protek L17.3 | `LÀM TAY` |
| | | – Mã QR đúng số tiền và nội dung | Protek L17.3 | Ngoài MVP |
| 5 | Kế toán / Tư vấn | Ghi khoản thu: số tiền, hình thức, chứng từ, thời điểm | Protek L17.2 | `ĐỢT 3` |
| 6 | Kế toán | Duyệt khoản thu sau khi kiểm tiền thực nhận. Người ghi không tự duyệt phiếu của mình. Chỉ khoản đã duyệt mới trừ công nợ | Protek L17.4 | `ĐỀ XUẤT` (kế hoạch: ghi là có hiệu lực ngay) |
| 7 | Kế toán | Ghi nhầm: tạo bút toán điều chỉnh có lý do, không sửa hay xóa khoản gốc | AMI | `ĐỢT 3` |
| 8 | Kế toán | In phiếu thu cho học viên | Protek L17.6 | `ĐỀ XUẤT` |
| 9 | Hệ thống | Công nợ = phải thu − đã thu hợp lệ | Protek L17.7 | `ĐỢT 3` |
| 10 | Hệ thống | Nhắc: quá hạn đóng, sắp thi còn nợ | Protek L17.7 | `ĐỀ XUẤT` (xem L22) |
| 11 | Kế toán | Xuất danh sách nợ kèm SĐT để gọi nhắc | Protek L17.8 | `ĐỀ XUẤT` |
| 12 | Học viên | Xem học phí, đã đóng, còn nợ trên app | Protek L20.4 | `ĐỢT 3–4` |

Khác Protek: còn nợ thì **không được xếp lịch thi** (`BR-33`), không có ngoại lệ. Không chặn đặt ca học.

#### L11. Tiền phải trả trường

Protek không có luồng này.

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Kế toán | Ghi số phải trả trường theo từng ghi danh | AMI | `ĐỢT 3` (chỉ theo dõi) |
| 2 | Kế toán | Lịch trả: khi ghi danh, khi khai giảng, khi học viên thi đỗ… | AMI | `CHƯA CHỐT Q1` |
| 3 | Kế toán | Ghi lần trả, đối soát với trường theo kỳ | AMI | Ngoài MVP, `LÀM TAY` |
| 4 | Kế toán | Học viên bỏ học, chuyển trường: điều chỉnh số phải trả | AMI | `CHƯA CHỐT Q2` |

#### L12. Hoàn tiền

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Học viên | Xin bỏ học, chuyển trường, khiếu nại | AMI | `LÀM TAY` |
| 2 | Quản trị | Quyết định số tiền hoàn theo chính sách | AMI | `CHƯA CHỐT Q2` |
| 3 | Kế toán | Ghi khoản hoàn như một bút toán điều chỉnh có lý do | AMI | Ngoài MVP |

---

### PHẦN V. ĐÀO TẠO

#### L13. Giáo viên đăng ký và được duyệt

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Giáo viên | Tự đăng ký trên app: họ tên, SĐT, email, mật khẩu, trường, hạng dạy. Vào app ngay | AMI. Protek do trung tâm tạo (L1.5, L1.7) | `ĐỢT 1` |
| 2 | Giáo viên | Khai số GPLX, số và hạn giấy phép dạy lái | Protek L1.5 | `ĐỀ XUẤT` |
| 3 | Quản trị | Hỏi trường: người này có đang dạy ở trường không, dạy hạng nào | AMI | `ĐỢT 1`, `LÀM TAY` |
| 4 | Quản trị | Duyệt hoặc từ chối (lý do). Chưa duyệt thì không khai ca, không xếp thi | AMI | `ĐỢT 1` |
| 5 | Hệ thống | Giấy phép dạy lái hết hạn: không khai ca sau ngày hết hạn, nhắc trước | Protek L1.5, L11.1, L22 | `ĐỀ XUẤT` |
| 6 | Quản trị | Giáo viên nghỉ hoặc chuyển trường: khóa tài khoản, hủy ca tương lai, báo học viên | AMI | `ĐỢT 1–2` |

#### L14. Khai ca và đặt ca

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Giáo viên | Khai ca: ngày giờ, địa điểm, loại buổi, sức chứa, hạn hủy. Ca hiện ngay | Protek L11.1 (đổi): Protek khai khung giờ theo xe, tối đa 28 ngày tới | `ĐỢT 2` |
| | | – Trùng giờ với ca khác của chính giáo viên: không lưu được | Protek L11.1 | `ĐỢT 2` |
| | | – Giới hạn số ngày được khai trước | Protek L11.1 | `ĐỀ XUẤT` |
| 2 | Học viên | Chọn ngày giờ, chọn một giáo viên đã khai ca vào giờ đó (cùng trường, đúng hạng, còn chỗ), bấm đặt | Protek L11.2 | `ĐỢT 2` |
| 3 | Hệ thống | Chặn quá sức chứa, chặn đặt trùng, giới hạn số buổi theo gói | AMI | `ĐỢT 2` |
| 4 | Giáo viên | Xác nhận hoặc từ chối lượt đặt | AMI. Protek đặt là có luôn | `ĐỢT 2`. Giữ chỗ khi chờ: `CHƯA CHỐT Q7` |
| 5 | Học viên | Hủy trước hạn hủy của ca | Protek L11.3 (Protek: trước 12 giờ) | `ĐỢT 2` |
| | | – Sát giờ hơn: gọi trung tâm | Protek L11.3 | `ĐỀ XUẤT` |
| 6 | Giáo viên | Sửa hoặc xóa ca đã có người đặt: các lượt đặt bị hủy, học viên được báo để đặt lại | AMI | `ĐỢT 2`. Hạn chót: `CHƯA CHỐT Q8` |
| 7 | Học viên | Không có giờ phù hợp: gửi 1–3 khung giờ mong muốn; giáo viên hoặc AMI gọi chốt | Protek L11.4–11.5 | `ĐỀ XUẤT` |
| 8 | NV hồ sơ | Đặt hộ học viên (học viên không dùng app) | Protek L11.6 | `ĐỀ XUẤT` |
| 9 | Hệ thống | Nhắc học viên và giáo viên trước buổi học | AMI | `ĐỢT 2` |

#### L15. Điểm danh và tiến độ

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Giáo viên | Chỉ từ giờ học trở đi: ghi Có mặt hoặc Vắng, giờ, km, nhận xét | Protek L11.7 | `ĐỢT 3` |
| 2 | Hệ thống | Sửa lại tạo bản mới, giữ bản cũ | Protek L11.9 | `ĐỢT 3` |
| | | – Sửa bắt buộc lý do; giáo viên chỉ sửa buổi mình ghi | Protek L11.9 | `ĐỀ XUẤT` (lý do) |
| 3 | Quản trị | Điều chỉnh tiến độ, bắt buộc lý do | Protek L11.9 | `ĐỢT 3` |
| 4 | Học viên | Xem tiến độ trên app | Protek L20.3 | `ĐỢT 3–4` |
| 5 | Hệ thống | Vắng nhiều lần: khóa đặt ca, thu phí | AMI | `CHƯA CHỐT Q10` (OPEN-8) |

Tiến độ giáo viên ghi trên AMI chỉ để theo dõi, **không thay** số liệu DAT chính thức của trường.

#### L15b. Đánh giá buổi học và hồ sơ giáo viên

Protek không có chức năng này. Đã chốt 15/12/2026: học viên đánh giá buổi học, chất lượng đánh giá hiển thị trên hồ sơ giáo viên. Đặc tả: UC-STU-10, UC-STU-11, UC-TEA-09, UC-ADM-17, BR-35.

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Hệ thống | Giáo viên điểm danh Có mặt (L15): mời học viên đánh giá buổi đó | AMI | `ĐỢT 3` |
| | | – Vắng, hủy, hết hạn chờ: không mời, không đánh giá được | AMI | `ĐỢT 3` |
| 2 | Học viên | Chấm 1–5 sao (bắt buộc), chọn tiêu chí, viết nhận xét (tùy chọn) | AMI | `ĐỢT 3`. Tiêu chí (đúng giờ, dễ hiểu, thái độ, an toàn): `CHƯA CHỐT Q16` |
| | | – Mỗi buổi chỉ một đánh giá; sửa được trong hạn, giữ bản cũ | AMI | `ĐỢT 3`. Hạn (đề xuất 7 ngày): `CHƯA CHỐT Q16` |
| | | – Học viên không xóa được đánh giá đã gửi | AMI | `ĐỢT 3` |
| 3 | Hệ thống | Tính lại điểm trên hồ sơ giáo viên: điểm trung bình, số lượt, phân bố sao, nhận xét | AMI | `ĐỢT 3` |
| | | – Dưới số lượt tối thiểu: hiện "Chưa đủ đánh giá" | AMI | Số lượt (đề xuất 5): `CHƯA CHỐT Q16` |
| 4 | Hệ thống | Báo giáo viên có đánh giá mới, không kèm tên học viên | AMI | `ĐỢT 3` |
| 5 | Học viên | Xem hồ sơ và điểm giáo viên khi chọn giáo viên để đặt ca (L14.2) | AMI | `ĐỢT 3`. Sắp xếp theo điểm: `CHƯA CHỐT Q16` |
| 6 | Giáo viên | Xem điểm và nhận xét về mình; không thấy tên học viên, không sửa hay xóa được | AMI | `ĐỢT 3` |
| | | – Trả lời nhận xét | AMI | Ngoài MVP, `CHƯA CHỐT Q16` |
| 7 | Quản trị | Xem tất cả đánh giá kèm tên học viên, lọc theo trường, giáo viên, số sao | AMI | `ĐỢT 3` |
| 8 | Quản trị | Ẩn nhận xét vi phạm (số sao vẫn tính) hoặc loại đánh giá không hợp lệ khỏi điểm. Bắt buộc lý do, có nhật ký, đảo lại được. Không sửa nội dung | AMI | `ĐỢT 3` |
| 9 | Hệ thống | Đánh giá 1–2 sao, hoặc giáo viên có điểm 30 ngày dưới 3,5: đưa vào việc cần xử lý (L22) | AMI | `ĐỀ XUẤT`, ngưỡng: `CHƯA CHỐT Q16` |
| 10 | Quản trị | Trao đổi với trường về giáo viên điểm thấp, ghi chú kết quả | AMI | `LÀM TAY` |
| 11 | Quản trị | Gửi điểm đánh giá cho trường; hiện điểm trên website | AMI | `CHƯA CHỐT Q6`, `Q16` |

Đánh giá không ảnh hưởng tiến độ, lượt đặt hay điều kiện dự thi.

#### L16. Trường xác nhận hoàn thành khóa

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Trường | Gửi danh sách học viên hoàn thành khóa (DAT đủ, đã thi tốt nghiệp) | AMI. Protek tự làm (L9–L13) | `LÀM TAY`, kênh và mẫu: `CHƯA CHỐT Q4` |
| 2 | NV hồ sơ | Nhập xác nhận cho từng ghi danh | AMI | `ĐỢT 4` |
| 3 | Hệ thống | Hồ sơ → Hoàn thành khóa. Đây là căn cứ xét dự thi | AMI | `ĐỢT 4` |

---

### PHẦN VI. THI

#### L17. Kỳ thi và lịch thi của học viên

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Trường | Báo kỳ sát hạch và danh sách học viên trường đã đăng ký | Protek L15.1 | `LÀM TAY` |
| 2 | Quản trị / Giáo viên | Tạo kỳ thi: trường, ngày giờ, địa điểm, hạng | Protek L15.2 | Danh mục kỳ thi `ĐÃ LÀM`; giáo viên tạo `ĐỢT 4` |
| 3 | Quản trị / Giáo viên | Xếp học viên vào kỳ thi, chọn phần thi | Protek L15.3 | `ĐỢT 4` |
| | | – Giáo viên chỉ xếp học viên của trường mình | AMI | `ĐỢT 4` |
| | | – Còn nợ: chặn, báo số tiền | AMI. Protek chỉ nhắc | `ĐỢT 4` |
| | | – Trùng lịch thi cùng hạng, cùng phần: chặn | Protek L15.3 | `ĐỢT 4` |
| | | – Thiếu điều kiện: cảnh báo; quản trị duyệt ngoại lệ; giáo viên tạo thì chờ quản trị duyệt | Protek L15.3 (đổi) | `ĐỢT 4` |
| 4 | Hệ thống | Lưu ảnh chụp điều kiện tại lúc xếp, người xếp | AMI | `ĐỢT 4` |
| 5 | Hệ thống | Báo học viên ngay; nhắc D-7, D-3, D-1 (giờ Việt Nam), không gửi trùng | AMI | `ĐỢT 4`. Mốc và kênh: `CHƯA CHỐT Q9` |
| 6 | Hệ thống | Lời nhắc ghi giấy tờ cần mang, địa điểm | Protek L15.5 | `ĐỢT 4` |
| 7 | Quản trị | Đổi ngày hoặc hủy lịch thi, bắt buộc lý do; học viên được báo, mốc nhắc tính lại | Protek L15.7 | `ĐỢT 4` |
| 8 | Hệ thống | Nhắc AMI: kỳ thi sắp tới chưa có danh sách, học viên sắp thi còn nợ | Protek L15.8 | `ĐỀ XUẤT` (xem L22) |

#### L18. Kết quả thi và thi lại

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Trường | Gửi kết quả | Protek L16 (đổi) | `LÀM TAY`, `CHƯA CHỐT Q4` |
| 2 | NV hồ sơ | Nhập Đỗ / Trượt / Vắng cho từng phần: lý thuyết, sa hình, đường trường. Chỉ từ ngày thi trở đi | Protek L16.2 | `ĐỢT 4` |
| | | – Học viên báo qua điện thoại: ghi "Báo đỗ / Báo trượt", thay khi có kết quả chính thức | Protek L16.2 | `ĐỀ XUẤT` |
| | | – Nhập từ tệp, ghép theo CCCD, xem trước rồi mới ghi | Protek L16.2 | Ngoài MVP |
| 3 | Hệ thống | Đỗ tất cả phần → Đỗ, chuyển sang L19 | Protek L16.3 | `ĐỢT 4` |
| 4 | Hệ thống | Trượt phần nào: tạo nhu cầu thi lại phần đó và phí thi lại | Protek L16.3, L16.5 | `ĐỢT 4` |
| 5 | Kế toán | Thu phí thi lại trước khi xếp kỳ mới | Protek L16.5 | `ĐỢT 4` |
| 6 | Hệ thống | Phần đã đỗ được bảo lưu theo thời hạn quy định | Protek L16.2 | `ĐỢT 4` |
| 7 | Quản trị | Sửa kết quả đã nhập: bắt buộc lý do, lưu nhật ký | Protek L16.4 | `ĐỢT 4` |
| 8 | Hệ thống | Qua ngày thi chưa có kết quả: nhắc | Protek L22 | `ĐỀ XUẤT` |

---

### PHẦN VII. GIẤY PHÉP LÁI XE

#### L19. Theo dõi và giao GPLX

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Hệ thống | Học viên đỗ vào danh sách "Chờ cấp bằng" | Protek L18.1 | `ĐỢT 4` |
| 2 | Hệ thống | Quá 30 ngày chưa có bằng: cảnh báo | Protek L18.1 | `ĐỀ XUẤT` |
| 3 | Trường | Báo đã nhận bằng từ Sở | AMI | `LÀM TAY` |
| 4 | NV hồ sơ | Ghi số GPLX, ngày cấp, ngày trường nhận | Protek L18.3 | `ĐỢT 4` (mốc). Số GPLX, ngày cấp: `ĐỀ XUẤT` |
| 5 | NV hồ sơ | Báo học viên tới nhận | Protek L18.4 | `ĐỢT 4` (thông báo) |
| 6 | NV hồ sơ / Trường | Giao bằng: ghi ngày, người giao, người nhận, hình thức, ảnh ký nhận | Protek L18.6 | `ĐỢT 4`. Ai giao: `CHƯA CHỐT Q3` |
| | | – Ghi nhầm: hủy ghi nhận, bắt buộc lý do | Protek L18.6 | `ĐỀ XUẤT` |
| 7 | Hệ thống | Hồ sơ → Đã giao bằng | Protek L18.6 | `ĐỢT 4` |
| | | – Đỗ nhưng còn nợ: có giữ bằng không | AMI | `CHƯA CHỐT Q10` (OPEN-8) |

---

### PHẦN VIII. APP

#### L20. Học viên dùng app

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Học viên | Đăng nhập chế độ Học viên bằng SĐT hoặc email + mật khẩu | Protek L20.2 (đổi): Protek dùng CCCD + SĐT | `ĐỢT 1` |
| | | – Sai nhiều lần: phải chờ | Protek L20.2 | `ĐỢT 1` |
| 2 | Học viên | Xem tổng quan: tiến độ, việc cần làm, buổi sắp tới, còn nợ | Protek L20.3 | `ĐỢT 3–4` |
| | | – "Điều kiện dự thi còn thiếu" | Protek L20.4 | `ĐỀ XUẤT` |
| 3 | Học viên | Đặt, hủy ca (L14) | Protek L20.4 | `ĐỢT 2` |
| 4 | Học viên | Xem học phí, công nợ (L10) | Protek L20.4 | `ĐỢT 3` |
| 5 | Học viên | Xem lịch thi, kết quả, GPLX | Protek L20.4 | `ĐỢT 4` |
| 6 | Học viên | Xem và sửa hồ sơ (trường được phép), tải giấy tờ | AMI | `ĐỢT 1`, `CHƯA CHỐT Q5` |
| 7 | Học viên | Đổi mật khẩu; xem thông báo | AMI | `ĐỢT 1–2` |
| 7b | Học viên | Đánh giá buổi đã học; xem hồ sơ và điểm giáo viên (L15b) | AMI | `ĐỢT 3` |
| 8 | Khách | Chưa đăng nhập: ôn lý thuyết, thi thử, xem trường, gửi đăng ký tư vấn | Protek L3 | Trên website `ĐÃ LÀM`; trên app `ĐỢT 1` |
| 9 | Hệ thống | Lưu token thiết bị; chỉ gửi push khi app ra mắt | AMI | `ĐỢT 2`, `ĐỢT 5` |

#### L21. Giáo viên dùng app

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Giáo viên | Đăng nhập chế độ Giáo viên bằng SĐT hoặc email + mật khẩu | Protek L21.2 (đổi): Protek dùng mã giáo viên + SĐT | `ĐỢT 1` |
| 2 | Giáo viên | Xem buổi dạy hôm nay, lượt đặt chờ xác nhận | Protek L21.3 | `ĐỢT 2` |
| 3 | Giáo viên | Mở, sửa, đóng ca (L14) | Protek L21.4 | `ĐỢT 2` |
| 4 | Giáo viên | Trả lời yêu cầu xin lịch của học viên | Protek L21.5 | `ĐỀ XUẤT` |
| 5 | Giáo viên | Điểm danh (L15), xếp lịch thi cho học viên trường mình (L17) | AMI | `ĐỢT 3–4` |
| 6 | Giáo viên | Xem điểm đánh giá và nhận xét trên hồ sơ của mình (L15b) | AMI | `ĐỢT 3` |

---

### PHẦN IX. ĐIỀU HÀNH

#### L22. Việc cần xử lý hằng ngày

Đặc tả AMI chưa có màn này. Protek gom việc theo mức khẩn; đề xuất AMI làm tương tự.

| Mức | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- |
| Làm ngay | Khách tới giờ hẹn hoặc quá hẹn | Protek L2.4 | `ĐỢT 1` (nhắc hẹn) |
| Làm ngay | Qua ngày thi chưa có kết quả | Protek L22 | `ĐỀ XUẤT` |
| Làm ngay | Hồ sơ bị trường trả lại | Protek L22 | `ĐỀ XUẤT` (cần L8) |
| Làm ngay | Lịch thi giáo viên tạo đang chờ duyệt; giáo viên chờ duyệt | AMI | `ĐỢT 1`, `ĐỢT 4` (hàng đợi) |
| Làm sớm | Thiếu giấy bắt buộc, giấy khám sắp hết hạn | Protek L5.5 | `ĐỀ XUẤT` |
| Làm sớm | Khoản thu chờ duyệt, quá hạn đóng học phí | Protek L22 | `ĐỀ XUẤT` |
| Làm sớm | Buổi học qua giờ chưa điểm danh | Protek L22 | `ĐỀ XUẤT` |
| Làm sớm | Đỗ quá 30 ngày chưa có bằng | Protek L18.1 | `ĐỀ XUẤT` |
| Làm sớm | Giấy phép dạy lái của giáo viên sắp hết hạn | Protek L22 | `ĐỀ XUẤT` |
| Làm sớm | Đánh giá 1–2 sao; giáo viên điểm thấp kéo dài (L15b) | AMI | `ĐỀ XUẤT` |
| Để ý | Kỳ thi trong 14 ngày; học viên sắp thi còn nợ | Protek L15.8 | `ĐỀ XUẤT` |
| Để ý | Đủ giấy tờ nhưng chưa bàn giao cho trường; bằng chờ giao | Protek L22 | `ĐỀ XUẤT` |

Mỗi nhân viên chỉ thấy việc thuộc quyền của mình. Việc đã xử lý xong tự biến mất khỏi danh sách (Protek L22.2–22.4).

#### L23. Báo cáo, nhật ký, sao lưu

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Quản trị | Nhật ký: đăng nhập, ai sửa gì, lúc nào, giá trị trước và sau; nhật ký lỗi | Protek L23.2 | `ĐÃ LÀM` (ghi tệp nhật ký). Màn hình tra cứu: `ĐỀ XUẤT` |
| 2 | Quản trị | Báo cáo tư vấn (L3.12), doanh thu và công nợ, tiến độ hồ sơ, kết quả thi theo trường; xuất Excel | Protek L23.1 | `ĐỀ XUẤT` |
| | | – Doanh thu, công nợ: chỉ người có quyền tài chính | Protek L23.1 | `ĐỀ XUẤT` |
| 3 | Quản trị | Báo cáo hoạt động giáo viên theo trường để gửi trường | AMI | `ĐỢT 3`, `CHƯA CHỐT Q6` |
| 4 | Quản trị | Sao lưu và khôi phục dữ liệu | Protek L23.4 | `ĐỢT 5` (kế hoạch chạy thử) |
| 5 | Quản trị | Xuất danh sách khách tư vấn ra CSV | AMI | `ĐÃ LÀM` (lệnh `leads:export`) |

#### L24. Nội dung website

| # | Ai | Việc | Nguồn | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Quản trị | Sửa trang chủ, khóa học, gói, video, mẹo thi, câu hỏi ôn thi, trường, lịch thi | Protek L26 (đổi): Protek kéo thả khối | `ĐÃ LÀM` |
| 2 | Quản trị | Lưu nháp trước khi xuất bản | Protek L26.2 | `ĐỀ XUẤT` (hiện lưu là hiện ngay) |

---

## 5. Phần của Protek AMI không làm

Từ 18/12/2026, giáo viên điều hành tự quản lý xe tập lái (L1.6), lớp trong khóa (L8), chạy chip (L14) và thi tốt nghiệp (L13) của trường mình trên trang `/giao-vien`. AMI vẫn không vận hành các việc này; dữ liệu chỉ để trường theo dõi.

| Luồng Protek | Lý do |
| --- | --- |
| L1.6 Xe tập lái | Xe là tài sản của trường. Trường tự khai trên `/giao-vien` |
| L4b Nhập hàng loạt từ ảnh CCCD | Ngoài MVP. Xem lại khi số hồ sơ lớn |
| L7 Gửi hồ sơ lên Sở | Trường nộp. AMI chỉ bàn giao cho trường (L8) |
| L8 Mở khóa, lớp | Trường mở khóa. AMI chỉ ghi khóa của trường khi ghi danh |
| L9 Bài giảng lý thuyết trên cổng | AMI đã có ôn tập và thi thử trên website; theo dõi "đã học" chưa có kế hoạch |
| L10 Cabin, L12 Sa hình, L14 Chạy chip | Trường tổ chức. Nếu giáo viên khai ca loại này trên AMI thì dùng chung L14 |
| L11b Đồng bộ DAT | Ngoài MVP. DAT là dữ liệu của trường |
| L13 Thi tốt nghiệp | Trường tổ chức và tự ghi trên `/giao-vien`. AMI nhận kết quả sát hạch qua L16 |
| L17.5 Ngân hàng tự duyệt phiếu | Ngoài MVP |
| L19 Cấp đổi GPLX | Chưa có trong kế hoạch. Có thể là dịch vụ thêm sau |
| L24 Nhiều chi nhánh | Ngoài MVP |
| L25 Đồng bộ phần mềm GPLX CSĐT | Việc của trường |

---

## 6. Câu hỏi AMI cần chốt

| Mã | Câu hỏi | Ảnh hưởng | Liên quan |
| --- | --- | --- | --- |
| Q1 | AMI thu toàn bộ học phí rồi trả trường, hay học viên đóng một phần cho trường? Trả trường vào mốc nào, đối soát thế nào? | L2, L10, L11 | Kế hoạch mục 3.7 |
| Q2 | Bỏ học, chuyển trường, khiếu nại: hoàn bao nhiêu, AMI hay trường chịu? Công nợ xử lý ra sao? | L7, L9, L11, L12 | OPEN-8 |
| Q3 | Ai giữ hồ sơ giấy, AMI có bàn giao hồ sơ cho trường không? Ai giao bằng cho học viên? | L8, L19 | Kế hoạch mục 7 |
| Q4 | Trường gửi danh sách hoàn thành khóa, lịch sát hạch, kết quả, ngày nhận bằng cho AMI qua kênh nào, mẫu nào, trong bao lâu? | L16, L17, L18, L19 | — |
| Q5 | Học viên được tự sửa những thông tin nào, có cần AMI duyệt không? | L6, L20 | OPEN-1 (chặn đợt 1) |
| Q6 | Thỏa thuận chia sẻ dữ liệu với trường; nội dung học viên đồng ý xử lý dữ liệu cá nhân | L2, L5, L23 | OPEN-7 |
| Q7 | Lượt đặt chờ xác nhận có giữ chỗ không, hết hạn sau bao lâu? | L14 | OPEN-3 (chặn đợt 2) |
| Q8 | Giáo viên được sửa, xóa ca đã có người đặt đến lúc nào? | L14 | OPEN-4 (chặn đợt 2) |
| Q9 | Lịch thi giáo viên tạo khi đủ điều kiện có cần quản trị xác nhận không? Mốc và kênh nhắc? | L17 | OPEN-10 (chặn đợt 4) |
| Q10 | Vắng nhiều lần xử lý thế nào? Đỗ nhưng còn nợ có giữ bằng không? | L15, L19 | OPEN-8 |
| Q11 | Có tách vai trò Nhân viên hồ sơ không? Có tách người ghi và người duyệt khoản thu không? | Mục 2, L10 | Kế hoạch mục 1 (ma trận quyền) |
| Q12 | Giấy khám sức khỏe không đạt thì xử lý hồ sơ thế nào? | L6 | Protek E.4 |
| Q13 | Hồ sơ sang "Đang học" do người bấm hay tự chuyển theo ngày khai giảng? | L7 | Protek E.3 |
| Q14 | Tư vấn viên có hoa hồng theo số học viên chốt không? Nếu có cần báo cáo | L3, L23 | Protek E.6 |
| Q15 | Công nghệ app, ai làm app, tài khoản store, dịch vụ push | L20, L21 | OPEN-9 (chặn đợt 1) |
| Q16 | Đánh giá buổi học: hạn đánh giá và hạn sửa, tiêu chí, số lượt tối thiểu để hiện điểm, sắp xếp giáo viên theo điểm, ngưỡng cảnh báo, giáo viên trả lời nhận xét, hiện trên website và gửi cho trường | L15b | OPEN-11 (chặn đợt 3) |

---

## 7. Phần mềm hỗ trợ đến đâu (15/12/2026)

| Giai đoạn | Tình trạng |
| --- | --- |
| Website: khóa học, gói, trường, lịch thi, ôn tập, thi thử, mẹo, video | Có |
| Khách tư vấn: nhận, chia, chăm sóc, hẹn, chốt hoặc mất | Có |
| Chuyển khách thành hồ sơ, danh sách học viên | Có |
| Trường đối tác: đăng ký qua web, duyệt, nhập từ tệp | Có |
| Tài khoản admin, nhật ký đăng nhập và thay đổi dữ liệu | Có |
| Sửa hồ sơ, giấy tờ, ghi danh, vai trò, tài khoản app | Chưa có (đợt 1) |
| Ca học, đặt ca, thông báo | Chưa có (đợt 2) |
| Học phí, công nợ, tiến độ, đánh giá buổi học | Chưa có (đợt 3) |
| Lịch thi học viên, kết quả, GPLX | Chưa có (đợt 4) |
| App học viên, giáo viên | Chưa có |

**Kết luận:** phần mềm hiện vận hành được đến bước chốt khách và tạo hồ sơ. Từ ghi danh trở đi AMI phải làm tay (Excel, Zalo, giấy) cho đến khi xong đợt 1–4. Trước khi làm đợt 1 cần trả lời Q5, Q11, Q15. Trước khi nhận học viên thật cần trả lời Q1, Q2, Q3, Q6.
