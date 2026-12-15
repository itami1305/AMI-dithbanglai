# AMI: tổng hợp chức năng và kế hoạch triển khai

> Ngày lập: 15/12/2026. Nguồn: [luồng Protek](luong-he-thong-protek.txt), [luồng vận hành AMI](luong-van-hanh-ami.md), [kế hoạch triển khai](ke-hoach-trien-khai-nghiep-vu-ami.md).
> Phạm vi: từ sau khi tạo hồ sơ học viên đến khi giao GPLX. Không gồm phần tìm khách, tư vấn, chốt và tạo hồ sơ.

## 1. Đánh giá tổng quan

| Mục | Đánh giá |
| --- | --- |
| Mô hình | Protek là phần mềm cho trung tâm tự đào tạo. AMI là trung gian: thu học phí, theo dõi học viên; trường đối tác dạy và tổ chức thi. |
| Tham khảo được | Giấy tờ, gửi hồ sơ, đặt lịch học, điểm danh, thu tiền, kỳ thi, kết quả, GPLX, nhắc việc. Phần lớn phải sửa cho hợp mô hình AMI. |
| AMI tự thiết kế | Ghi danh vào khóa của trường, tiền trả trường, duyệt giáo viên, đánh giá buổi học. |
| Đã có | Danh mục trường đối tác, danh mục kỳ thi, tài khoản admin, ghi nhật ký. |
| Chưa có | Toàn bộ nghiệp vụ sau bước tạo hồ sơ, và app. Hiện phải làm tay. |
| Thời gian | **19–28 tuần (khoảng 4,5–6,5 tháng)**, chi tiết ở mục 4. |
| Rủi ro chính | Chưa chốt cách chia tiền với trường, chính sách hoàn tiền, thỏa thuận dữ liệu và đội làm app. |

## 2. Chức năng chính

**Cột Tham khảo:** `Protek` = theo Protek; `Protek (đổi)` = lấy từ Protek, sửa cho AMI; `AMI` = riêng AMI. Lx là số luồng trong tài liệu Protek.
**Cột Đợt:** dấu `*` = đề xuất thêm, chưa có trong kế hoạch, cần AMI duyệt.

### 2.1. Hồ sơ và ghi danh

| Chức năng | Tham khảo | Đợt |
| --- | --- | --- |
| Phân quyền nhân viên theo vai trò | Protek L1 | 1 |
| Giấy tờ, giấy khám sức khỏe: tải tệp, xác nhận, theo dõi hạn và giấy còn thiếu | Protek L5 | 1 |
| Trạng thái hồ sơ: cảnh báo thiếu điều kiện, duyệt ngoại lệ có lý do, lưu lịch sử | Protek L6 | 1 |
| Ghi danh vào khóa của trường, bảo lưu, chuyển trường | AMI | 1 |
| Bàn giao hồ sơ cho trường theo đợt: biên bản, ghi nhận hoặc trả lại | Protek L7 (đổi) | 1* |

### 2.2. Giáo viên, lịch học, đào tạo

| Chức năng | Tham khảo | Đợt |
| --- | --- | --- |
| Giáo viên tự đăng ký trên app, AMI xác minh với trường rồi duyệt | AMI | 1 |
| Giáo viên khai ca; học viên đặt và hủy ca | Protek L11 (đổi) | 2 |
| Giáo viên xác nhận lượt đặt; giới hạn số buổi theo gói | AMI | 2 |
| Thông báo và nhắc lịch học | AMI | 2 |
| Điểm danh, ghi giờ và km, theo dõi tiến độ | Protek L11 | 3 |
| Học viên đánh giá buổi học, điểm hiện trên hồ sơ giáo viên | AMI | 3 |
| Nhập xác nhận hoàn thành khóa từ trường | AMI | 4 |

### 2.3. Học phí và công nợ

| Chức năng | Tham khảo | Đợt |
| --- | --- | --- |
| Lập học phí, ghi khoản thu, tính công nợ | Protek L17 | 3 |
| Lịch đóng theo đợt, bút toán điều chỉnh khi ghi nhầm | AMI | 3 |
| Duyệt khoản thu, in phiếu thu, xuất danh sách nợ | Protek L17 | 3* |
| Theo dõi số tiền phải trả trường | AMI | 3 |

### 2.4. Thi và GPLX

| Chức năng | Tham khảo | Đợt |
| --- | --- | --- |
| Xếp học viên vào kỳ thi, kiểm tra điều kiện | Protek L15 (đổi) | 4 |
| Chặn xếp lịch thi khi còn nợ (Protek chỉ nhắc) | AMI | 4 |
| Báo lịch thi, nhắc trước 7, 3 và 1 ngày (mốc chờ chốt) | AMI | 4 |
| Nhập kết quả từng phần, thi lại phần trượt, phí thi lại | Protek L16 (đổi) | 4 |
| Theo dõi bằng: chờ cấp, trường đã nhận, đã giao | Protek L18 (đổi) | 4 |

### 2.5. App và điều hành

| Chức năng | Tham khảo | Đợt |
| --- | --- | --- |
| App học viên: hồ sơ, đặt ca, tiến độ, học phí, lịch thi, kết quả, GPLX | Protek L20 (đổi) | 1–4 |
| App giáo viên: khai ca, điểm danh, xếp lịch thi cho học viên trường mình | Protek L21 (đổi) | 1–4 |
| Màn "Việc cần xử lý" hằng ngày theo mức khẩn | Protek L22 | 4* |
| Báo cáo doanh thu, công nợ, tiến độ, kết quả thi; xuất Excel | Protek L23 | 4* |

**Không làm:** quản lý xe, mở khóa và lớp, cabin, sa hình, chạy chip, thi tốt nghiệp, nộp hồ sơ lên Sở (việc của trường).
**Ngoài giai đoạn này:** đồng bộ DAT, ngân hàng tự khớp tiền, hoàn tiền trên phần mềm, cấp đổi GPLX, nhiều chi nhánh.

## 3. Việc AMI cần làm

| # | Việc | Hạn |
| --- | --- | --- |
| 1 | Chốt công nghệ app, đội làm app, tài khoản App Store và Google Play | Trước đợt 1 |
| 2 | Chốt vai trò nhân viên; học viên được tự sửa thông tin nào | Trước đợt 1 |
| 3 | Chốt ai giữ hồ sơ giấy, có bàn giao cho trường không, ai giao bằng | Trước đợt 1 |
| 4 | Duyệt hoặc bỏ các chức năng có dấu `*` ở mục 2 | Trước đợt 1 |
| 5 | Chốt quy tắc giữ chỗ khi chờ xác nhận, hạn giáo viên sửa hoặc xóa ca | Trước đợt 2 |
| 6 | Chốt cách thu học phí, mốc trả tiền và đối soát với trường | Trước đợt 3 |
| 7 | Chốt quy tắc đánh giá buổi học | Trước đợt 3 |
| 8 | Chốt cách duyệt lịch thi do giáo viên tạo, mốc và kênh nhắc | Trước đợt 4 |
| 9 | Thống nhất với trường kênh, mẫu và thời hạn gửi: hoàn thành khóa, lịch thi, kết quả, ngày nhận bằng | Trước đợt 4 |
| 10 | Chốt chính sách hoàn tiền, bỏ học, chuyển trường; vắng nhiều; đỗ nhưng còn nợ | Trước khi nhận học viên thật |
| 11 | Ký thỏa thuận dữ liệu với trường; soạn nội dung học viên đồng ý xử lý dữ liệu cá nhân | Trước khi nhận học viên thật |

## 4. Giai đoạn và thời gian

Đơn vị: tuần, các đợt làm lần lượt.

| Đợt | Nội dung | Kế hoạch gốc | Thêm app | Thêm mục `*` | Tổng |
| --- | --- | --- | --- | --- | --- |
| 0 | Khảo sát, chốt quy trình, dữ liệu mẫu, thiết kế màn hình | 1–2 | 0 | 0 | **1–2** |
| 1 | Phân quyền, hồ sơ, giấy tờ, ghi danh, tài khoản app, duyệt giáo viên | 3–4 | 1 | 0–1 | **4–6** |
| 2 | Khai ca, đặt ca, thông báo, nhắc lịch | 3–4 | 1 | 0 | **4–5** |
| 3 | Điểm danh, tiến độ, học phí, công nợ, đánh giá | 2–3 | 0–1 | 1 | **3–5** |
| 4 | Lịch thi, kết quả, thi lại, GPLX, nhắc việc, báo cáo | 3–4 | 1 | 0–1 | **4–6** |
| 5 | Nhập dữ liệu thật, tập huấn, chạy thử, phát hành app | 2–3 | 1 | 0 | **3–4** |
| | **Tổng** | **14–20** | **4–5** | **1–3** | **19–28** |

- **Nhân sự giả định:** 2–3 lập trình viên web/API, 1 lập trình viên app, 1 người nghiệp vụ kiêm kiểm thử.
- **Độ tin cậy:** cột "Kế hoạch gốc" lấy từ kế hoạch triển khai. Hai cột "Thêm" là ước lượng sơ bộ của tài liệu này, phải tính lại sau đợt 0.
- **Cách rút ngắn:** làm học phí song song với lịch học; bỏ các mục `*` giảm 1–3 tuần.
- **Thứ tự bắt buộc:** hồ sơ xong trước lịch học; công nợ xong trước xếp lịch thi.
- **Đã tính cả:** việc còn lại của phần khách tư vấn trong đợt 1 (gộp khách trùng, nhắc hẹn, phân quyền xem khách).
