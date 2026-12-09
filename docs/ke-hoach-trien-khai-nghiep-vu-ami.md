# Kế hoạch triển khai nền tảng quản lý học viên AMI

> Trạng thái: dự thảo kế hoạch để chốt đặc tả và chia việc; chưa phải cam kết tiến độ hay đặc tả API cuối cùng. Cập nhật: 09/12/2026.

## 1. Mục tiêu và ranh giới

AMI kết nối học viên với giáo viên, thu thập thông tin từ nhiều trường đào tạo để tư vấn nơi học/thi phù hợp, và theo dõi hành trình **lead → học viên → lịch học/nhắc lịch → giao dịch/học phí → đào tạo → lịch thi → kết quả → trả GPLX**. Dữ liệu hồ sơ do admin AMI quản lý; trường đối tác chỉ cung cấp thông tin tuyển sinh/lịch thi, chưa có tài khoản quản trị trong MVP. AMI thu học phí và theo dõi công nợ học viên.

Nghiệp vụ tham khảo tài liệu [ProTek – Hồ sơ năng lực](https://docs.google.com/presentation/d/1BFO4KeIU693_Ill7ysfqJDv8hDL4DnDx/edit?slide=id.p9#slide=id.p9), **không sao chép giao diện, mã nguồn hoặc tài sản của Protek**. Thiết kế theo nhận diện và kiến trúc AMI. Tài liệu giới thiệu không thay thế quy trình và biểu mẫu thực tế của AMI.

MVP gồm admin web, giao diện web cho giáo viên để đăng ký/xử lý lịch và xác nhận tiến độ, cùng API cho app học viên tương lai; **chưa xây app học viên**. API đăng ký học viên vẫn thuộc MVP và có thể kiểm thử độc lập trước khi app ra mắt.

### Hiện trạng cần tận dụng/kiểm tra lại khi bắt đầu

- [Danh mục quản trị](../config/admin.php) đã có hạng bằng, khóa/gói học, trường thi, lịch thi; cần xác minh dữ liệu thật và quan hệ trước khi tái sử dụng, tránh nhầm khóa học giới thiệu trên website với lớp đào tạo vận hành.
- [Tuyến lead admin](../routes/admin-operations.php) hiện là điểm xem lead; [API hiện có](../routes/api.php) gồm lead và lịch thi. Không mặc định coi đây là tài khoản/hồ sơ học viên hay API riêng tư đã có sẵn.
- [Tuyến quản trị tài khoản](../routes/admin-auth.php) hiện phục vụ tài khoản quản trị; tài khoản học viên/giáo viên cần phân biệt quyền, phiên và dữ liệu.
- Các tệp hiện trạng có thay đổi chưa commit tại thời điểm lập kế hoạch; khảo sát lại trạng thái trước khi triển khai, không ghi đè công việc đang làm.

## 2. Quyết định nghiệp vụ đã chốt

| Chủ đề | Quy tắc MVP |
| --- | --- |
| Học viên | Admin tạo/quản lý hồ sơ và tài khoản; admin có quyền đặt lại mật khẩu. Học viên có thể tự đăng ký qua API dành cho app, xác minh email; admin duyệt và liên kết thủ công với lead/hồ sơ hiện có. Chưa duyệt/liên kết thì không xem tiến độ hoặc đặt lịch. |
| Mật khẩu | Admin nhập mật khẩu mới và báo học viên qua kênh riêng; **không bắt buộc đổi ở lần đăng nhập sau**, theo quyết định hiện tại. Không hiển thị lại mật khẩu, không ghi mật khẩu vào log/thông báo; ghi nhật ký người thực hiện và thời điểm. Nên đánh giá lại rủi ro vận hành này trước khi phát hành. |
| Giáo viên | Tự đăng ký, admin xét duyệt. Sau duyệt, giáo viên tự tạo/sửa/xóa thời khóa biểu của mình; lịch tự công bố ngay sau khi lưu. |
| Đặt lịch | Học viên đặt trên ca còn chỗ; giáo viên xác nhận. Giáo viên khai sức chứa và hạn hủy của ca. Nếu sửa/xóa ca đã có người đặt, hủy các lượt đặt liên quan, báo học viên đặt lại; không âm thầm chuyển sang giờ mới. |
| Tiến độ | MVP giáo viên tự xác nhận điểm danh/buổi học/tiến trình; webhook để giai đoạn sau khi có nguồn và đặc tả. Dữ liệu tự khai không được mặc nhiên coi là dữ liệu DAT được cơ quan/nhà cung cấp xác nhận. |
| Tài chính | Học phí theo hồ sơ, ghi nhận thu thủ công theo đợt và xem công nợ; chưa hóa đơn, hoàn tiền, đối soát ngân hàng. |
| Thi và GPLX | Admin nhập lịch thi, thông tin trường và kết quả thủ công; điều kiện dự thi là cảnh báo, admin được quyết định ngoại lệ nếu ghi lý do và để lại nhật ký. Admin cập nhật trạng thái trả GPLX. |
| Thông báo | Email và thông báo lưu trong hệ thống/API cho học viên; push chỉ bật khi app có thiết bị/token và tích hợp gửi thông báo. |

## 3. Luồng và dữ liệu lõi

1. **Lead:** tiếp nhận nguồn liên hệ hiện có, ghi nhu cầu hạng bằng/địa bàn, người phụ trách và lịch hẹn; kiểm tra trùng email/số điện thoại trước khi chuyển đổi. Không xóa lead khi tạo hồ sơ.
2. **Học viên:** admin tạo hồ sơ từ lead hoặc trực tiếp; gắn trường/khóa/lớp, trạng thái hồ sơ và tài khoản học viên. Một tài khoản chỉ liên kết với hồ sơ được admin xác nhận; thao tác liên kết/gỡ liên kết lưu lịch sử.
3. **Giáo viên/lịch:** hồ sơ giáo viên qua xét duyệt; ca học có thời gian, địa điểm, loại buổi, giáo viên, sức chứa, hạn hủy, trạng thái và chỗ còn lại. Xe là tài nguyên/thuộc tính ca nếu thực tế sử dụng; quy tắc chống trùng xe/giáo viên cần chốt trong giai đoạn khảo sát.
4. **Đặt và học:** lượt đặt có trạng thái chờ giáo viên xác nhận, xác nhận, học viên hủy, giáo viên hủy, hoàn tất, vắng mặt. Sau buổi học, giáo viên ghi nhận điểm danh, giờ/km hoặc nhận xét; lịch sử thay đổi không bị ghi đè. Quy tắc DAT hợp lệ tách khỏi tiến độ tự khai.
5. **Học phí:** lưu số phải thu theo hồ sơ và các lần thu với người nhập, thời điểm, phương thức, chứng từ tham chiếu; công nợ = số phải thu trừ số thu hợp lệ. Mọi điều chỉnh cần có lý do và dấu vết, không sửa mất giao dịch gốc.
6. **Thi/GPLX:** gắn kỳ thi với trường, hạng và học viên; lưu ảnh chụp điều kiện tại thời điểm chốt, cảnh báo thiếu điều kiện, quyết định ngoại lệ có lý do; kết quả từng lần thi, đợt thi lại nếu cần, ngày nhận và trạng thái đã giao bằng.

Các nhóm dữ liệu cần thiết kế: `leads`, `students`, `student_accounts`, `teachers`, `schools`, `training_courses/classes`, `lesson_slots`, `bookings`, `attendance/progress`, `fee_plans`, `payments`, `exam_schedules/registrations/results`, `license_deliveries`, `notifications`, `audit_events`. Đây là nhóm khái niệm, **không phải tên bảng bắt buộc**; khảo sát migration hiện có trước khi chốt schema. Thông tin định danh, hồ sơ và tiền cần giới hạn truy cập, sao lưu và chính sách lưu giữ phù hợp.

## 4. Backlog theo đợt và phụ thuộc

### Đợt 0 — Khảo sát và chốt đặc tả (dự kiến 1–2 tuần)

- Kiểm kê dữ liệu lead, khóa, trường và lịch thi đang có; xác định nguồn tin cậy và dữ liệu trùng.
- Phỏng vấn admin/giáo viên, thống nhất trạng thái hồ sơ, lịch, buổi học, thu tiền, kỳ thi và GPLX; nhận mẫu thực tế gồm thời khóa biểu, phiếu thu, điều kiện dự thi và thông báo.
- Chốt ma trận quyền, quy tắc sức chứa/trùng lịch/hủy, định nghĩa tiến độ, các trường dữ liệu được phép giáo viên cập nhật, kế hoạch email và tiêu chí nghiệm thu.
- Đầu ra: sơ đồ luồng, schema đề xuất, hợp đồng API sơ bộ, backlog được ưu tiên và bộ dữ liệu thử nghiệm đã ẩn thông tin cá nhân.

### Đợt 1 — Nền hồ sơ, tài khoản và quyền (dự kiến 2–3 tuần sau đợt 0)

- Mô hình học viên/giáo viên tách quyền admin; chuyển lead thành hồ sơ không làm mất liên hệ gốc, tìm và xử lý trùng.
- Admin tạo tài khoản học viên, đặt lại mật khẩu, duyệt tài khoản tự đăng ký và liên kết hồ sơ thủ công; giáo viên tự đăng ký và chờ admin duyệt.
- API đăng ký/xác minh email/đăng nhập/đăng xuất, bảo vệ truy cập theo chủ sở hữu. Giới hạn tốc độ, kiểm tra email đã tồn tại, hết hạn token xác minh, vô hiệu hóa phiên/token cũ theo chính sách đã chốt.
- Nghiệm thu: tài khoản chưa duyệt không thấy dữ liệu hồ sơ; tài khoản A không truy cập hồ sơ B; admin liên kết đúng lead/hồ sơ và có nhật ký.

### Đợt 2 — Lịch học, đặt chỗ, thông báo (dự kiến 3–4 tuần)

- Giao diện giáo viên tự tạo/công bố/sửa/xóa ca; lịch admin theo dõi; API liệt kê chỗ trống và đặt/hủy của học viên.
- Giáo viên xác nhận lượt đặt; xử lý cạnh tranh đặt chỗ bằng giao dịch và ràng buộc dữ liệu; chặn trùng lượt và chặn vượt sức chứa.
- Sửa/xóa ca đã có người đặt phải hủy lượt liên quan trong cùng luồng xử lý, ghi lịch sử và xếp thông báo; không gửi email trước khi giao dịch dữ liệu hoàn tất. Thiết lập nhắc lịch có chống gửi trùng và theo múi giờ Việt Nam.
- Nghiệm thu: hai học viên đặt chỗ cuối cùng đồng thời chỉ một người thành công; ca thay đổi/hủy không còn lượt đặt hiệu lực và người bị ảnh hưởng được thông báo; giới hạn hủy có hiệu lực.

### Đợt 3 — Tiến độ, học phí và công nợ (dự kiến 2–3 tuần)

- Giáo viên cập nhật điểm danh/tiến độ các buổi được phân công; admin theo dõi và điều chỉnh có lý do. API học viên chỉ đọc tiến độ của chính mình.
- Admin thiết lập học phí hồ sơ, nhập thu theo đợt, tra cứu công nợ và lịch sử giao dịch; xử lý nhập nhầm bằng nghiệp vụ điều chỉnh có dấu vết.
- Nghiệm thu: buổi chưa học không được tính hoàn thành; sửa tiến độ có lịch sử; công nợ tính nhất quán từ số phải thu và khoản thu hợp lệ; học viên khác không xem được giao dịch.

### Đợt 4 — Thi, kết quả, GPLX và chạy thử (dự kiến 3–4 tuần)

- Admin nhập lịch/trường thi, xếp học viên, rà cảnh báo điều kiện, ghi quyết định ngoại lệ; nhập kết quả và theo dõi trả GPLX.
- API tiến độ tổng hợp, lịch học/lịch thi, giao dịch/công nợ theo quyền, thông báo; lập tài liệu API để app sử dụng sau.
- Kiểm thử toàn luồng, nhập/đối soát dữ liệu thực tế được phép sử dụng, tập huấn admin/giáo viên, sao lưu và kế hoạch quay lui; chạy thử với một nhóm nhỏ trước khi mở rộng.
- Nghiệm thu: đi được từ lead đến trả GPLX; dữ liệu thu, lịch và kết quả khớp hồ sơ; mọi ngoại lệ dự thi có người quyết định, lý do và thời gian.

**Đường găng:** đợt 0 → hồ sơ/tài khoản → giáo viên và đặt lịch → tiến độ → điều kiện thi → nghiệm thu. Tài chính có thể xây song song với lịch sau khi hồ sơ ổn định; lịch thi hiện có cần được rà soát để tái sử dụng, không triển khai trùng.

## 5. Hợp đồng API dự kiến (để thiết kế, chưa chốt endpoint)

- Công khai/có giới hạn: đăng ký, xác minh email, đăng nhập; thông tin trường/khóa/lịch thi công khai theo chính sách AMI.
- Học viên đã duyệt và liên kết: hồ sơ của tôi, tiến độ, lịch/ca còn chỗ, tạo/xem/hủy lượt đặt, học phí/công nợ của tôi, kỳ thi/kết quả/GPLX, thông báo của tôi.
- Giáo viên đã duyệt: ca của tôi, lượt đặt và xác nhận, điểm danh/tiến độ đối với buổi phụ trách.
- Admin: duyệt tài khoản, liên kết hồ sơ, quản lý nghiệp vụ, điều chỉnh và báo cáo.

Giữ quy ước `/v1` đang dùng trong [API hiện tại](../routes/api.php), nhưng API cá nhân cần cơ chế xác thực người dùng và kiểm soát quyền riêng; **API key dùng cho endpoint hiện có không thay thế xác thực học viên**. Định nghĩa response lỗi, phân trang, idempotency cho thao tác ghi và phiên bản API trước khi app triển khai. Không mở cache dùng chung cho dữ liệu cá nhân.

## 6. Kiểm thử, triển khai và đo lường

- Kiểm thử chức năng theo trạng thái và vai trò; chú trọng xác minh email, duyệt/liên kết, đặt chỗ đồng thời, sửa/xóa lịch, gửi thông báo lỗi, điều chỉnh thu tiền và ngoại lệ dự thi.
- Kiểm thử quyền trên toàn bộ API và admin; lưu nhật ký nhưng không lưu mật khẩu hoặc dữ liệu nhạy cảm không cần thiết. Thử sao lưu/khôi phục, kiểm tra tác vụ email/nhắc lịch chạy lại không gửi trùng.
- Triển khai theo migration tương thích dữ liệu cũ, môi trường thử nghiệm, chạy pilot, đối soát kết quả, mở rộng theo đợt; có người chịu trách nhiệm duyệt dữ liệu và phương án quay lui.
- Chỉ số sau pilot: tỷ lệ tài khoản liên kết đúng hồ sơ, tỷ lệ đặt thành công, lượt vượt sức chứa/trùng lịch (mục tiêu 0), thông báo gửi/đọc, tỷ lệ buổi được xác nhận và số giao dịch phải điều chỉnh.

## 7. Ước lượng và phần chưa chốt

Tổng tham khảo **11–16 tuần** cho khảo sát, xây dựng và pilot với giả định 2–3 lập trình viên cùng người phụ trách nghiệp vụ/kiểm thử, dữ liệu mẫu và môi trường email sẵn có. Các đợt có thể chồng lấn có kiểm soát; không cộng cơ học thời lượng từng đợt thành ngày cam kết. Nếu thiếu nhân sự, mẫu dữ liệu hoặc thay đổi luồng duyệt, phải ước lượng lại sau đợt 0.

Ngoài MVP: app di động, push notification, webhook/DAT từ nhà cung cấp, Excel nhập hàng loạt, Zalo/SMS, ngân hàng, hoàn tiền/hóa đơn, tài khoản trường đối tác và mô hình nhiều trung tâm. Chỉ đưa vào kế hoạch chi tiết khi có API/quyền truy cập, quy trình đối soát và nhu cầu đã xác nhận.

**Cần xác nhận ở đợt 0:** chính sách email hợp lệ và học viên không có email; xác minh email khi admin tạo tài khoản; kênh chuyển mật khẩu do admin đặt; quyền học viên tự hủy sau khi giáo viên xác nhận; sửa ca ảnh hưởng những lượt nào; định mức/loại buổi đào tạo và tính DAT; điều kiện dự thi theo hạng/trường; chứng từ thu và cách xử lý nhập nhầm; ai xác nhận đã giao GPLX; kênh email gửi và chi phí vận hành. Những mục này là câu hỏi mở, không tự coi là quyết định đã chốt.
