# Kế hoạch triển khai nền tảng quản lý học viên AMI

> Trạng thái: dự thảo kế hoạch để chốt đặc tả và chia việc; chưa phải cam kết tiến độ hay đặc tả API cuối cùng. Cập nhật: 10/12/2026 (chốt học viên và giáo viên dùng app).

## 1. Mục tiêu và ranh giới

AMI kết nối học viên với giáo viên, thu thập thông tin từ nhiều trường đào tạo để tư vấn nơi học/thi phù hợp, và theo dõi hành trình **lead → học viên → lịch học/nhắc lịch → giao dịch/học phí → đào tạo → lịch thi → kết quả → trả GPLX**. Dữ liệu hồ sơ do admin AMI quản lý. **Trường đối tác vừa là cơ sở đào tạo vừa là nơi tổ chức thi** (một thực thể); giáo viên trên AMI là giáo viên của trường đối tác, AMI không tuyển giáo viên độc lập. Trường cung cấp thông tin tuyển sinh/lịch thi, chưa có tài khoản quản trị trong MVP. AMI thu học phí và theo dõi công nợ học viên.

Nghiệp vụ tham khảo tài liệu [ProTek – Hồ sơ năng lực](https://docs.google.com/presentation/d/1BFO4KeIU693_Ill7ysfqJDv8hDL4DnDx/edit?slide=id.p9#slide=id.p9), **không sao chép giao diện, mã nguồn hoặc tài sản của Protek**. Thiết kế theo nhận diện và kiến trúc AMI. Tài liệu giới thiệu không thay thế quy trình và biểu mẫu thực tế của AMI.

MVP gồm **admin web** cho AMI và **một app AMI** với hai chế độ **học viên** và **giáo viên** *(chốt 11/12/2026)*. App dùng API `/v1` có xác thực theo người dùng. Giáo viên **không có giao diện web riêng**: tự đăng ký, khai/xử lý ca, xác nhận lượt đặt và ghi tiến độ đều làm trên app AMI ở chế độ giáo viên. API được xây và kiểm thử độc lập trước, app tích hợp theo từng đợt. Push notification được thiết kế sẵn (lưu token thiết bị) và **chỉ bật gửi khi app ra mắt**. *(Quyết định 10/12/2026, thay phương án cũ: web giáo viên + API cho app học viên tương lai, chưa xây app.)*

### Hiện trạng cần tận dụng/kiểm tra lại khi bắt đầu

- [Danh mục quản trị](../config/admin.php) đã có hạng bằng, khóa/gói học, trường thi, lịch thi; cần xác minh dữ liệu thật và quan hệ trước khi tái sử dụng, tránh nhầm khóa học giới thiệu trên website với lớp đào tạo vận hành.
- [Tuyến lead admin](../routes/admin-operations.php) hiện là điểm xem lead; [API hiện có](../routes/api.php) gồm lead và lịch thi. Không mặc định coi đây là tài khoản/hồ sơ học viên hay API riêng tư đã có sẵn.
- [Tuyến quản trị tài khoản](../routes/admin-auth.php) hiện phục vụ tài khoản quản trị; tài khoản học viên/giáo viên cần phân biệt quyền, phiên và dữ liệu.
- Các tệp hiện trạng có thay đổi chưa commit tại thời điểm lập kế hoạch; khảo sát lại trạng thái trước khi triển khai, không ghi đè công việc đang làm.

### Khoảng trống đã xác định trong mã nguồn (09/12/2026)

| Kế hoạch cần | Hiện trạng | Việc phải làm |
| --- | --- | --- |
| Kiểm tra trùng email/số điện thoại khi chuyển lead | **Đã làm (09/12/2026):** `leads` có thêm email, tỉnh/thành, `phone_normalized`, trạng thái, người phụ trách, lịch hẹn, lý do thất bại | Rà lại khi có dữ liệu thật |
| Quản lý lead | **Đã làm (09/12/2026):** danh sách lọc theo trạng thái/người phụ trách, cảnh báo trùng SĐT, modal xử lý, nhật ký chăm sóc `lead_activities`, chuyển lead Đã chốt thành hồ sơ `students` tối thiểu | Hồ sơ học viên mới có thông tin liên hệ và trạng thái "Mới"; giấy tờ, ghi danh khóa, tài khoản để các đợt sau |
| Tài khoản học viên/giáo viên và API cá nhân | Chỉ có guard `admin` (session) và bảng `admin_users`; chưa có bảng người dùng khác, **chưa cài Sanctum/Passport** | Chốt cơ chế xác thực API (đề xuất Laravel Sanctum) dùng cho cả hai chế độ của app AMI; tách quyền token theo loại tài khoản (học viên/giáo viên) |
| App AMI (chế độ học viên và giáo viên) | Chưa có | Chốt công nghệ app, đội làm app, tài khoản App Store/Google Play, dịch vụ push và kênh phát hành thử |
| Ma trận quyền nội bộ | `AdminUser` chỉ có `is_active`, không có vai trò | Thêm vai trò admin (ví dụ: quản trị, tư vấn, kế toán) trước khi mở chức năng tài chính/ngoại lệ dự thi |
| Trường đối tác dùng chung đào tạo và thi | Bảng `exam_schools` chỉ có `code, name, province, address, phone` | Tái sử dụng làm danh mục trường đối tác (cân nhắc đổi tên khái niệm), bổ sung hạng được đào tạo, đầu mối liên hệ, trạng thái hợp tác |
| Xếp học viên vào kỳ thi | `exam_schedules.license_classes` lưu JSON; khóa ngoại `exam_school_id` đang `cascadeOnDelete` | Chuẩn hóa hạng thi thành quan hệ khi làm đăng ký thi; đổi sang chặn xóa (restrict/soft delete) trước khi có đăng ký/kết quả gắn vào kỳ thi |

## 2. Quyết định nghiệp vụ đã chốt

| Chủ đề | Quy tắc MVP |
| --- | --- |
| Học viên | **Học viên không tự đăng ký tài khoản** *(chốt 10/12/2026)*. Admin tạo tài khoản app từ lead (ngay khi chuyển lead thành hồ sơ) hoặc từ hồ sơ có sẵn; tài khoản gắn cố định với một hồ sơ, không có bước duyệt/liên kết. Admin có quyền đặt lại mật khẩu và khóa tài khoản. Hồ sơ do admin hoặc chính học viên (trên app, chỉ các trường được phép) cập nhật; mọi thay đổi lưu lịch sử. |
| Mật khẩu | Admin nhập mật khẩu mới và báo học viên qua kênh riêng; **không bắt buộc đổi ở lần đăng nhập sau**, theo quyết định hiện tại. Không hiển thị lại mật khẩu, không ghi mật khẩu vào log/thông báo; ghi nhật ký người thực hiện và thời điểm. Nên đánh giá lại rủi ro vận hành này trước khi phát hành. **Đã chốt 10/12/2026:** admin đặt mật khẩu đầu tiên và đặt lại được; học viên tự đổi mật khẩu trên app sau khi đăng nhập; không dùng liên kết đặt mật khẩu một lần. |
| Trường đối tác | Một thực thể dùng chung cho đào tạo và thi. Học viên ghi danh vào khóa của một trường; giáo viên, xe/sân tập, dữ liệu DAT và đăng ký sát hạch thuộc trường. |
| Giáo viên | Là giáo viên của trường đối tác. Tự đăng ký và chọn trường, **đăng nhập app được ngay** kể cả khi chưa duyệt; admin xét duyệt sau khi **xác minh với trường** người đó đang công tác và hạng được dạy. Chưa duyệt thì chỉ xem trạng thái/sửa hồ sơ/nhận thông báo, **không tạo được lịch học, lịch thi** *(chốt 10/12/2026)*. Sau duyệt, giáo viên tự tạo/sửa/xóa thời khóa biểu của mình trên app (chế độ giáo viên); lịch tự công bố ngay sau khi lưu. Khi giáo viên nghỉ/chuyển trường: khóa tài khoản, hủy ca tương lai theo quy tắc hủy ca. |
| Thù lao giáo viên | **Trường trả tiền cho giáo viên; AMI không trả trực tiếp.** AMI không quản lý lương/thù lao giáo viên, chỉ cung cấp số liệu buổi dạy khi trường cần. |
| Trường xem hoạt động giáo viên | Trường được xem hoạt động của giáo viên thuộc trường mình trên AMI (ca đã mở, lượt đặt, buổi đã dạy, điểm danh). Trong MVP thực hiện bằng báo cáo admin xuất theo trường; tài khoản trường vẫn ngoài MVP. |
| Thỏa thuận dữ liệu với trường | **Chưa được xác nhận.** Trước khi chia sẻ dữ liệu học viên/giáo viên với trường (kể cả báo cáo hoạt động) cần thỏa thuận về phạm vi dữ liệu, mục đích và trách nhiệm bảo mật. |
| Đặt lịch | Học viên đặt trên ca còn chỗ; giáo viên xác nhận. Giáo viên khai sức chứa và hạn hủy của ca. Nếu sửa/xóa ca đã có người đặt, hủy các lượt đặt liên quan, báo học viên đặt lại; không âm thầm chuyển sang giờ mới. |
| Tiến độ | MVP giáo viên tự xác nhận điểm danh/buổi học/tiến trình; webhook để giai đoạn sau khi có nguồn và đặc tả. Dữ liệu tự khai không được mặc nhiên coi là dữ liệu DAT được cơ quan/nhà cung cấp xác nhận. |
| Tài chính | Học phí theo hồ sơ, ghi nhận thu thủ công theo đợt và xem công nợ; chưa hóa đơn, hoàn tiền, đối soát ngân hàng. |
| Thi và GPLX | Admin nhập kỳ thi, thông tin trường và kết quả thủ công; **lịch thi của học viên do admin hoặc giáo viên (cho học viên trường mình) tạo**, hệ thống báo học viên ngay và nhắc khi gần ngày thi; điều kiện dự thi là cảnh báo, admin được quyết định ngoại lệ nếu ghi lý do và để lại nhật ký. Admin cập nhật trạng thái trả GPLX. |
| Kênh sử dụng | Học viên và giáo viên dùng **một app AMI**, hai chế độ học viên/giáo viên; admin dùng admin web. Không làm web cho giáo viên hay học viên. |
| Đánh giá buổi học | **Chốt 15/12/2026:** học viên đánh giá buổi học đã học (lượt Hoàn tất); chất lượng đánh giá (điểm trung bình, số lượt, phân bố sao, nhận xét) hiển thị trên hồ sơ giáo viên. Giáo viên không thấy tên người đánh giá; admin chỉ ẩn nhận xét vi phạm hoặc loại đánh giá không hợp lệ, có lý do. Hạn đánh giá, tiêu chí, số lượt tối thiểu, ngưỡng cảnh báo: còn mở (mục 7). |
| Thông báo | Email và thông báo lưu trong hệ thống, xem được trên app AMI ở cả hai chế độ. MVP thiết kế sẵn bảng token thiết bị và API đăng ký/hủy token; **chỉ bật gửi push khi app ra mắt** (pilot). |

## 3. Luồng và dữ liệu lõi

1. **Lead:** tiếp nhận nguồn liên hệ hiện có, ghi nhu cầu hạng bằng/địa bàn, người phụ trách và lịch hẹn; **kiểm tra trùng email/số điện thoại ngay khi tiếp nhận** và lần nữa khi chuyển đổi. Trạng thái lead (đã chốt): Mới → Đang tư vấn → Hẹn gặp (bắt buộc thời gian hẹn) → Đã chốt / Thất bại (bắt buộc lý do). Mọi thay đổi trạng thái, phân công, lịch hẹn, liên hệ và **ghi chú tiến trình** do người tư vấn nhập được lưu thành nhật ký, không sửa/xóa. Chỉ lead Đã chốt mới chuyển thành hồ sơ; chặn chuyển nếu đã có hồ sơ trùng SĐT/email; sau khi chuyển, trạng thái lead bị khóa. Không xóa lead khi tạo hồ sơ.
2. **Học viên:** admin tạo hồ sơ từ lead hoặc trực tiếp; quản lý **danh mục giấy tờ** (CCCD, ảnh, giấy khám sức khỏe còn hạn, GPLX hiện có nếu nâng hạng) với trạng thái đủ/thiếu/hết hạn. Tài khoản app do admin tạo từ lead/hồ sơ, gắn cố định với một hồ sơ. Admin hoặc học viên cập nhật hồ sơ (học viên chỉ sửa trường được phép, giấy tờ tải lên chờ admin xác nhận); lưu lịch sử người sửa, thời điểm, giá trị trước/sau.
3. **Ghi danh khóa tại trường:** thực thể trung tâm nối hồ sơ với đào tạo và thi — trường đối tác, hạng, mã khóa của trường, ngày khai giảng/bế giảng, gói học AMI đã bán, trạng thái ghi danh. Một hồ sơ có thể có nhiều ghi danh theo thời gian (chuyển trường, nâng hạng) nhưng chỉ một ghi danh hiệu lực cho mỗi hạng.
4. **Giáo viên/lịch:** giáo viên thuộc một trường, qua xét duyệt có xác minh với trường; ca học có thời gian, địa điểm, loại buổi, giáo viên, sức chứa, hạn hủy, trạng thái và chỗ còn lại. Xe/sân tập là tài nguyên của trường. Giáo viên còn dạy học viên ngoài AMI nên AMI chỉ chặn trùng trong dữ liệu của mình; giáo viên chịu trách nhiệm khai ca không trùng lịch ngoài hệ thống.
5. **Đặt và học:** học viên chỉ đặt ca của giáo viên thuộc trường mình đang ghi danh, trong định mức buổi của gói học. Lượt đặt có trạng thái chờ giáo viên xác nhận, xác nhận, học viên hủy, giáo viên hủy, hoàn tất, vắng mặt. Sau buổi học, giáo viên ghi nhận điểm danh, giờ/km hoặc nhận xét; lịch sử thay đổi không bị ghi đè. Cần chốt quy tắc vắng mặt nhiều lần (khóa đặt lịch, phí).
6. **Tiến độ và hoàn thành khóa:** tiến độ do giáo viên ghi nhận phục vụ theo dõi; DAT và kết quả kiểm tra kết thúc khóa là dữ liệu của trường. Admin nhập/đối chiếu **xác nhận hoàn thành khóa từ trường** — đây là căn cứ xét điều kiện dự thi, không dùng tiến độ tự khai thay thế.
7. **Học phí:** lưu số phải thu theo hồ sơ, **lịch thanh toán theo đợt** (cọc, các đợt, hạn) và các lần thu với người nhập, thời điểm, phương thức, chứng từ tham chiếu; ghi nhận phí phát sinh (thi lại, học thêm). Công nợ = số phải thu trừ số thu hợp lệ. Ghi nhận **số phải trả trường** theo từng ghi danh để biết công nợ hai chiều (đối soát/chi trả cho trường ngoài MVP). Mọi điều chỉnh cần có lý do và dấu vết, không sửa mất giao dịch gốc.
8. **Thi:** trường đăng ký sát hạch, AMI ghi nhận kỳ thi của học viên; lưu ảnh chụp điều kiện tại thời điểm chốt, cảnh báo thiếu điều kiện, quyết định ngoại lệ có lý do. Kết quả lưu **theo từng phần thi** (lý thuyết, mô phỏng, sa hình, đường trường) cho từng lần thi; thi lại chỉ phần trượt, kèm phí thi lại và thời hạn bảo lưu kết quả theo quy định hiện hành. **Lịch thi của học viên** (xếp học viên vào một kỳ thi) do admin hoặc giáo viên tạo; giáo viên chỉ tạo cho học viên đang ghi danh tại trường mình, không được duyệt ngoại lệ điều kiện — lịch thiếu điều kiện chờ admin duyệt. Khi có/đổi/hủy lịch thi, học viên được báo ngay; gần ngày thi hệ thống nhắc theo các mốc cấu hình (đề xuất D-7, D-3, D-1), không gửi trùng.
9. **GPLX:** mốc đỗ → chờ cấp → trường đã nhận bằng → đã giao học viên (người giao, ngày, hình thức). Xử lý trường hợp đỗ nhưng còn nợ cần chốt ở đợt 0.

### Máy trạng thái hồ sơ (đề xuất)

```text
Mới → Chờ đủ giấy tờ → Đã ghi danh khóa → Đang học → Hoàn thành khóa
    → Chờ thi → Đang thi (đỗ/trượt từng phần, có thể lặp) → Đỗ → Chờ cấp bằng → Đã giao bằng
Nhánh phụ: Bảo lưu ⇄ Đang học · Hủy/Bỏ học (lý do, xử lý công nợ) · Chuyển trường (ghi danh mới, giữ lịch sử)
```

Điều kiện chặn khi chuyển trạng thái (thiếu giấy tờ, còn nợ, chưa hoàn thành khóa) là **cảnh báo**, admin được duyệt ngoại lệ nếu ghi lý do và để lại nhật ký — cùng một quy tắc cho cả hệ thống, không chỉ riêng điều kiện dự thi.

Các nhóm dữ liệu cần thiết kế: `leads`, `students`, `student_documents`, `student_accounts`, `teachers` (thuộc trường), `schools` (trường đối tác dùng chung đào tạo và thi), `enrollments` (ghi danh khóa tại trường), `training_courses/classes`, `status_history`, `lesson_slots`, `bookings`, `attendance/progress`, `lesson_reviews`, `fee_plans/installments`, `payments`, `school_payables`, `course_completions`, `exam_schedules/registrations/results` (kết quả theo phần thi), `license_deliveries`, `notifications`, `audit_events`. Đây là nhóm khái niệm, **không phải tên bảng bắt buộc**; khảo sát migration hiện có trước khi chốt schema. Thông tin định danh, hồ sơ và tiền cần giới hạn truy cập, sao lưu và chính sách lưu giữ phù hợp.

### Bảo vệ dữ liệu cá nhân

Hệ thống sẽ lưu số điện thoại, email, CCCD, ảnh, hồ sơ thi và giao dịch. Trước khi thu thập trên hệ thống cần chốt, theo quy định hiện hành của Việt Nam về bảo vệ dữ liệu cá nhân: nội dung và cách lưu sự đồng ý của học viên/giáo viên, mục đích xử lý, thời hạn lưu giữ và xóa, người được truy cập từng loại dữ liệu, quy trình xử lý yêu cầu xem/sửa/xóa và xử lý sự cố lộ lọt. Dữ liệu CCCD/ảnh lưu ở vùng lưu trữ riêng tư, không đặt trong thư mục public.

## 4. Backlog theo đợt và phụ thuộc

### Đợt 0 — Khảo sát và chốt đặc tả (dự kiến 1–2 tuần)

- Kiểm kê dữ liệu lead, khóa, trường và lịch thi đang có; xác định nguồn tin cậy và dữ liệu trùng.
- Phỏng vấn admin/giáo viên, thống nhất trạng thái hồ sơ, lịch, buổi học, thu tiền, kỳ thi và GPLX; nhận mẫu thực tế gồm thời khóa biểu, phiếu thu, điều kiện dự thi và thông báo.
- Chốt ma trận quyền, quy tắc sức chứa/trùng lịch/hủy, định nghĩa tiến độ, các trường dữ liệu được phép giáo viên cập nhật, kế hoạch email và tiêu chí nghiệm thu.
- Chốt hạ tầng: queue worker, scheduler (nhắc lịch), nhà cung cấp email, môi trường staging; chốt cơ chế xác thực API.
- Chốt app: công nghệ (native hoặc đa nền tảng), đội/nhân sự làm app, tài khoản App Store/Google Play, dịch vụ push (ví dụ FCM), kênh phát hành thử và phiên bản hệ điều hành tối thiểu.
- Gán người phụ trách và hạn trả lời cho từng câu hỏi mở ở mục 7; các câu chặn đợt 1 (trường hồ sơ học viên được tự sửa) phải có câu trả lời trước khi kết thúc đợt 0.
- Đầu ra: sơ đồ luồng, khung màn hình (wireframe) app AMI cho chế độ học viên và chế độ giáo viên, schema đề xuất, hợp đồng API sơ bộ, ma trận quyền (gồm vai trò nội bộ admin), backlog được ưu tiên và bộ dữ liệu thử nghiệm đã ẩn thông tin cá nhân.

### Đợt 1 — Nền hồ sơ, tài khoản và quyền (dự kiến 3–4 tuần sau đợt 0)

- ~~Mở rộng lead (email, trạng thái, người phụ trách, lịch hẹn, chuẩn hóa số điện thoại) và màn hình xử lý lead trong admin.~~ Đã làm 09/12/2026, gồm chuyển lead thành hồ sơ tối thiểu. Còn lại: gộp lead trùng, giao việc/nhắc lịch hẹn, phân quyền xem lead theo vai trò.
- Cài cơ chế xác thực API đã chốt cho cả học viên và giáo viên (token tách theo loại tài khoản); vai trò nội bộ cho admin.
- Khởi tạo app AMI: khung dự án, màn hình đăng nhập chọn chế độ học viên/giáo viên, đăng ký giáo viên, đăng xuất, màn hình chờ duyệt; bản build thử nội bộ.
- Mô hình học viên/giáo viên tách quyền admin; chuyển lead thành hồ sơ không làm mất liên hệ gốc, tìm và xử lý trùng.
- Danh mục trường đối tác, danh mục giấy tờ hồ sơ, ghi danh khóa tại trường và lịch sử trạng thái hồ sơ theo máy trạng thái ở mục 3.
- Admin tạo tài khoản học viên từ lead (khi chuyển hồ sơ) hoặc từ hồ sơ có sẵn, đặt lại mật khẩu, khóa/mở khóa; admin cập nhật hồ sơ, học viên tự cập nhật hồ sơ trên app (có lịch sử thay đổi); giáo viên tự đăng ký, chọn trường, đăng nhập được ngay và chờ admin duyệt sau khi xác minh với trường; chưa duyệt thì API ca học/lịch thi/dữ liệu học viên trả lỗi chờ duyệt.
- API đăng nhập/đăng xuất/đổi mật khẩu cho học viên (không có API đăng ký học viên), API xem/cập nhật hồ sơ của tôi; API đăng ký (trả token ngay)/đăng nhập/đăng xuất cho giáo viên, phân quyền theo trạng thái duyệt; bảo vệ truy cập theo chủ sở hữu. Giới hạn tốc độ, kiểm tra email đã tồn tại, hết hạn token xác minh, vô hiệu hóa phiên/token cũ theo chính sách đã chốt.
- Nghiệm thu: không tạo được tài khoản học viên từ app; tài khoản bị khóa không đăng nhập được; tài khoản A không xem/sửa hồ sơ B; học viên không sửa được trường chỉ admin được sửa; tạo tài khoản và cập nhật hồ sơ đều có nhật ký; giáo viên chờ duyệt đăng nhập được nhưng không tạo được ca học/lịch thi, sau khi duyệt thì tạo được.

### Đợt 2 — Lịch học, đặt chỗ, thông báo (dự kiến 3–4 tuần)

- API và màn hình chế độ giáo viên tự tạo/công bố/sửa/xóa ca, xem lịch dạy; lịch admin theo dõi; API và màn hình chế độ học viên xem chỗ trống, đặt/hủy.
- API đăng ký/hủy token thiết bị cho cả hai chế độ (lưu token, chưa gửi push); danh sách thông báo trên app.
- Học viên chỉ thấy/đặt ca của giáo viên thuộc trường đang ghi danh, trong định mức buổi của gói học.
- Giáo viên xác nhận lượt đặt; xử lý cạnh tranh đặt chỗ bằng giao dịch và ràng buộc dữ liệu; chặn trùng lượt và chặn vượt sức chứa.
- Sửa/xóa ca đã có người đặt phải hủy lượt liên quan trong cùng luồng xử lý, ghi lịch sử và xếp thông báo; không gửi email trước khi giao dịch dữ liệu hoàn tất. Thiết lập nhắc lịch có chống gửi trùng và theo múi giờ Việt Nam.
- Nghiệm thu: hai học viên đặt chỗ cuối cùng đồng thời chỉ một người thành công; ca thay đổi/hủy không còn lượt đặt hiệu lực và người bị ảnh hưởng được thông báo; giới hạn hủy có hiệu lực.

### Đợt 3 — Tiến độ, học phí và công nợ (dự kiến 2–3 tuần)

- Giáo viên cập nhật điểm danh/tiến độ các buổi được phân công ở chế độ giáo viên; admin theo dõi và điều chỉnh có lý do. Chế độ học viên chỉ đọc tiến độ, học phí/công nợ của chính mình.
- Admin thiết lập học phí hồ sơ và lịch thanh toán theo đợt, nhập thu, ghi phí phát sinh, tra cứu công nợ và lịch sử giao dịch; xử lý nhập nhầm bằng nghiệp vụ điều chỉnh có dấu vết.
- Ghi nhận số phải trả trường theo ghi danh (chỉ theo dõi, chưa chi trả/đối soát).
- Đánh giá buổi học: sau khi giáo viên điểm danh có mặt, app mời học viên đánh giá (1–5 sao, tiêu chí và nhận xét tùy chọn); hồ sơ giáo viên trên app (chế độ học viên khi chọn giáo viên, chế độ giáo viên) và trong admin hiện điểm trung bình, số lượt, phân bố sao, nhận xét; admin xem kèm tên học viên, ẩn nhận xét hoặc loại khỏi điểm có lý do.
- Báo cáo hoạt động giáo viên theo trường (ca, lượt đặt, buổi đã dạy, điểm danh) để admin xuất cho trường — **chỉ phát hành sau khi thỏa thuận dữ liệu với trường được xác nhận**.
- Nghiệm thu: buổi chưa học không được tính hoàn thành; sửa tiến độ có lịch sử; công nợ tính nhất quán từ số phải thu và khoản thu hợp lệ; học viên khác không xem được giao dịch; chỉ lượt Hoàn tất của chính học viên được đánh giá, mỗi lượt một lần; điểm trên hồ sơ giáo viên khớp các đánh giá không bị loại; giáo viên không thấy tên người đánh giá.

### Đợt 4 — Thi, kết quả, GPLX và nghiệm thu (dự kiến 3–4 tuần)

- Chuẩn hóa hạng thi của `exam_schedules` thành quan hệ và đổi khóa ngoại trường thi sang chặn xóa trước khi gắn đăng ký/kết quả.
- Admin nhập xác nhận hoàn thành khóa từ trường; nhập kỳ thi, tạo lịch thi cho học viên được trường đăng ký thi, duyệt lịch thi giáo viên tạo, rà cảnh báo điều kiện, ghi quyết định ngoại lệ; nhập kết quả theo từng phần thi, thi lại và theo dõi các mốc trả GPLX.
- API và màn hình chế độ giáo viên: tạo/sửa/hủy lịch thi cho học viên của trường mình.
- Nhắc lịch thi: báo khi có/đổi/hủy lịch thi, nhắc theo mốc gần ngày thi (dùng hạ tầng nhắc lịch của đợt 2, chống gửi trùng, giờ Việt Nam).
- API và màn hình chế độ học viên: tiến độ tổng hợp, lịch học/lịch thi, kết quả thi, GPLX, giao dịch/công nợ theo quyền, thông báo; hoàn thiện tài liệu API.
- Kiểm thử toàn luồng; nghiệm thu: đi được từ lead đến trả GPLX; dữ liệu thu, lịch và kết quả khớp hồ sơ; mọi ngoại lệ dự thi có người quyết định, lý do và thời gian.

### Đợt 5 — Chạy thử và mở rộng (dự kiến 2–3 tuần)

- Nhập/đối soát dữ liệu thực tế được phép sử dụng, tập huấn admin/giáo viên, sao lưu và kế hoạch quay lui.
- Phát hành app AMI lên kênh thử (TestFlight/Google Play internal testing) cho nhóm pilot; bật gửi push.
- Pilot với một nhóm nhỏ, theo dõi chỉ số ở mục 6, sửa lỗi phát sinh trước khi mở rộng; phát hành công khai lên store sau pilot.

**Đường găng:** đợt 0 → hồ sơ/tài khoản → giáo viên và đặt lịch → tiến độ → điều kiện thi → nghiệm thu → pilot. Màn hình app làm song song, theo sau API của từng đợt (app không đi trước API). Tài chính có thể xây song song với lịch học sau khi hồ sơ ổn định; vì **công nợ chặn xếp lịch thi** (đã chốt 10/12/2026), tài chính/công nợ phải xong trước phần xếp lịch thi ở đợt 4. Lịch thi hiện có cần được rà soát để tái sử dụng, không triển khai trùng.

## 5. Hợp đồng API dự kiến (để thiết kế, chưa chốt endpoint)

- Công khai/có giới hạn: đăng nhập học viên; đăng ký và đăng nhập giáo viên (đăng nhập được khi chờ duyệt); thông tin trường/khóa/lịch thi công khai theo chính sách AMI.
- Học viên (tài khoản do admin cấp, đang hoạt động): hồ sơ của tôi (xem và cập nhật trường được phép), đổi mật khẩu, tiến độ, lịch/ca còn chỗ, tạo/xem/hủy lượt đặt, học phí/công nợ của tôi, kỳ thi/kết quả/GPLX, thông báo của tôi.
- Thiết bị (cả hai chế độ): đăng ký/hủy token push; token được lưu từ MVP, chỉ gửi push khi app ra mắt.
- Giáo viên đã duyệt (chế độ giáo viên): ca của tôi, lượt đặt và xác nhận, điểm danh/tiến độ đối với buổi phụ trách.
- Admin: tạo/khóa tài khoản học viên, duyệt giáo viên, quản lý nghiệp vụ, điều chỉnh và báo cáo.

Giữ quy ước `/v1` đang dùng trong [API hiện tại](../routes/api.php), nhưng API cá nhân cần cơ chế xác thực người dùng và kiểm soát quyền riêng; **API key dùng cho endpoint hiện có không thay thế xác thực học viên/giáo viên**; token học viên không gọi được API của giáo viên và ngược lại. Định nghĩa response lỗi, phân trang, idempotency cho thao tác ghi và phiên bản API trước khi app triển khai. Không mở cache dùng chung cho dữ liệu cá nhân.

## 6. Kiểm thử, triển khai và đo lường

- Kiểm thử app AMI ở cả hai chế độ trên iOS và Android (thiết bị thật), gồm đổi chế độ bằng đăng xuất/đăng nhập, gồm mất mạng giữa chừng, phiên hết hạn và bắt cập nhật phiên bản.
- Kiểm thử chức năng theo trạng thái và vai trò; chú trọng tạo tài khoản học viên từ lead, quyền sửa hồ sơ, xác minh email và duyệt giáo viên, đặt chỗ đồng thời, sửa/xóa lịch, gửi thông báo lỗi, điều chỉnh thu tiền và ngoại lệ dự thi.
- Kiểm thử quyền trên toàn bộ API và admin; lưu nhật ký nhưng không lưu mật khẩu hoặc dữ liệu nhạy cảm không cần thiết. Thử sao lưu/khôi phục, kiểm tra tác vụ email/nhắc lịch chạy lại không gửi trùng.
- Triển khai theo migration tương thích dữ liệu cũ, môi trường thử nghiệm, chạy pilot, đối soát kết quả, mở rộng theo đợt; có người chịu trách nhiệm duyệt dữ liệu và phương án quay lui.
- Chỉ số sau pilot: tỷ lệ học viên được cấp tài khoản và đăng nhập thành công, tỷ lệ đặt thành công, lượt vượt sức chứa/trùng lịch (mục tiêu 0), thông báo gửi/đọc, tỷ lệ buổi được xác nhận và số giao dịch phải điều chỉnh.

## 7. Ước lượng và phần chưa chốt

Tổng tham khảo **14–18 tuần** (cộng tuần tự các đợt là 14–20 tuần; mức trên thấp hơn nhờ chồng lấn có kiểm soát) cho khảo sát, xây dựng và pilot với giả định 2–3 lập trình viên cùng người phụ trách nghiệp vụ/kiểm thử, dữ liệu mẫu và môi trường email sẵn có. Ước lượng đã tính phần việc nền chưa có trong mã nguồn (xác thực API, vai trò admin, mở rộng lead), chuẩn giao diện admin của dự án (modal iframe, điều khiển chuyên dụng, rà soát desktop/mobile) và tách pilot thành đợt riêng. Các đợt có thể chồng lấn có kiểm soát; không cộng cơ học thời lượng từng đợt thành ngày cam kết. Nếu thiếu nhân sự, mẫu dữ liệu hoặc thay đổi luồng duyệt, phải ước lượng lại sau đợt 0.

> **Lưu ý (10/12/2026):** ước lượng trên lập khi MVP chưa gồm app và giáo viên dùng web. Sau quyết định học viên và giáo viên dùng app (một app AMI hai chế độ, chốt 11/12/2026), **ước lượng này không còn đủ**: phải ước lượng lại phần app sau đợt 0, khi đã chốt công nghệ app và nhân sự mobile. Phần web giáo viên được bỏ.

Ngoài MVP: gửi push trước khi app ra mắt (MVP chỉ lưu token), webhook/DAT từ nhà cung cấp, Excel nhập hàng loạt, Zalo/SMS, ngân hàng, hoàn tiền/hóa đơn, tài khoản trường đối tác và mô hình nhiều trung tâm. Chỉ đưa vào kế hoạch chi tiết khi có API/quyền truy cập, quy trình đối soát và nhu cầu đã xác nhận.

**Ưu tiên cao — chặn thiết kế schema/đợt 1–2, cần trả lời đầu tiên:**

1. **Tài khoản và hồ sơ học viên:** học viên được tự sửa những trường hồ sơ nào, thay đổi có cần admin duyệt không? *(Học viên tự đăng ký đã bỏ 10/12/2026; tên đăng nhập đã chốt 10/12/2026: email hoặc số điện thoại.)*
2. **Học viên được đặt lịch với giáo viên nào:** *(đã chốt 10/12/2026)* giáo viên thuộc trường đối tác, học viên chỉ đặt với giáo viên của trường mình ghi danh; ở mỗi buổi học, học viên chọn một trong các giáo viên đã tạo thời khóa biểu (ca) vào buổi đó, không phân công giáo viên cố định.
3. **Lượt đặt chờ xác nhận có giữ chỗ không:** nếu có, sau bao lâu giáo viên không xác nhận thì tự hết hạn; nếu không, xử lý thế nào khi xác nhận vượt sức chứa?
4. **Giới hạn giáo viên sửa/xóa ca đã có người đặt:** hạn chót trước giờ học, cần admin duyệt hay chỉ ghi nhận và theo dõi tần suất?
5. **Công nợ có chặn đặt lịch hoặc dự thi không** *(đã chốt 10/12/2026)*: còn công nợ thì chặn xếp lịch thi; không chặn đặt ca học.
6. **Cách giao mật khẩu** *(đã chốt 10/12/2026)*: admin đặt mật khẩu đầu tiên và đặt lại được; học viên tự đổi sau khi đăng nhập.
7. **Thỏa thuận dữ liệu với trường đối tác** (chưa xác nhận): phạm vi dữ liệu học viên/giáo viên được chia sẻ, mục đích, trách nhiệm bảo mật; quy trình trường xác minh giáo viên khi duyệt.
8. Quy tắc vắng mặt nhiều lần, xử lý học viên đỗ nhưng còn nợ, và các nhánh bảo lưu/bỏ học/chuyển trường (hoàn phí ngoài MVP nhưng cần quy tắc công nợ).
9. **App:** công nghệ (native hay đa nền tảng), ai làm app, ai sở hữu tài khoản App Store/Google Play, phiên bản hệ điều hành tối thiểu, chính sách bắt cập nhật. *(Một app hay hai app: đã chốt 11/12/2026 — một app AMI, hai chế độ học viên và giáo viên.)*
10. **Lịch thi do giáo viên tạo:** khi đủ điều kiện có hiệu lực ngay hay luôn cần admin xác nhận? Mốc nhắc lịch thi (đề xuất D-7, D-3, D-1 lúc 08:00) và kênh nhắc.
11. **Đánh giá buổi học** *(chặn đợt 3)*: hạn đánh giá và hạn sửa (đề xuất 7 ngày); tiêu chí; số lượt tối thiểu để hiện điểm (đề xuất 5); có sắp xếp giáo viên theo điểm không; ngưỡng cảnh báo điểm thấp; giáo viên có được trả lời nhận xét không; có hiện điểm trên website và gửi cho trường không (gắn với mục 7).

**Đã chốt sau rà soát luồng (09/12/2026):** trường đào tạo và trường thi là một thực thể; giáo viên là giáo viên của trường đối tác; trường trả thù lao giáo viên, AMI không trả trực tiếp; trường được xem hoạt động giáo viên của mình.

**Đã chốt (10/12/2026):** học viên và giáo viên dùng app, bỏ web giáo viên; MVP xây một app AMI với hai chế độ học viên và giáo viên (chốt 11/12/2026); push được thiết kế sẵn và chỉ bật gửi khi app ra mắt. Học viên không tự đăng ký: admin tạo tài khoản từ lead/hồ sơ, học viên hoặc admin cập nhật hồ sơ. Giáo viên đăng nhập được ngay sau khi đăng ký nhưng phải được duyệt mới tạo lịch học, lịch thi. Giáo viên hoặc admin tạo lịch thi cho học viên; hệ thống báo và nhắc học viên khi gần ngày thi. Học viên chọn giáo viên trong số giáo viên đã tạo thời khóa biểu vào buổi học đó. Còn công nợ thì chặn xếp lịch thi (không chặn đặt ca học). Admin đặt mật khẩu đầu tiên và đặt lại được; học viên tự đổi sau khi đăng nhập. Học viên và giáo viên đăng nhập app bằng email hoặc số điện thoại (cùng một mật khẩu; SĐT bắt buộc, email có thì dùng được).

**Cần xác nhận thêm ở đợt 0:** các trường hồ sơ học viên được tự sửa; quyền học viên tự hủy sau khi giáo viên xác nhận; sửa ca ảnh hưởng những lượt nào; định mức/loại buổi đào tạo và tính DAT; điều kiện dự thi theo hạng/trường; chứng từ thu và cách xử lý nhập nhầm; ai xác nhận đã giao GPLX; kênh email gửi và chi phí vận hành. Những mục này là câu hỏi mở, không tự coi là quyết định đã chốt.
