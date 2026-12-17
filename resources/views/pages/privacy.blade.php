@extends('layouts.app', [
    'title' => 'Chính sách bảo mật',
    'description' => 'AMI thu thập dữ liệu nào trên website và ứng dụng AMI đi thi bằng lái, dùng để làm gì, lưu bao lâu và cách yêu cầu xóa.',
    'breadcrumbs' => ['Chính sách bảo mật' => route('privacy')],
])

@section('content')
<section class="py-14">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-extrabold text-gray-900 mb-6">Chính sách bảo mật</h1>
        <div class="ami-rich">
            <p>Áp dụng cho ứng dụng di động <strong>AMI đi thi bằng lái</strong> và website {{ config('site.website') }}, do <strong>{{ config('site.company') }}</strong> (gọi tắt là AMI) vận hành. Cập nhật lần cuối: 16/12/2026.</p>

            <h2 class="text-xl font-bold text-gray-900 pt-4">1. Dữ liệu AMI thu thập</h2>
            <ul>
                <li><strong>Khách chưa đăng nhập:</strong> xem nội dung, ôn câu hỏi và thi thử không cần cung cấp thông tin. Khi bạn gửi yêu cầu tư vấn, AMI nhận họ tên, số điện thoại, hạng bằng quan tâm và ghi chú bạn nhập.</li>
                <li><strong>Học viên:</strong> họ tên, ngày sinh, số CCCD, số điện thoại, email, địa chỉ; giấy tờ bạn tải lên (CCCD, ảnh 3×4, giấy khám sức khỏe, giấy phép lái xe hiện có); lịch học, kết quả buổi học, đánh giá giáo viên, kết quả ôn tập, lịch thi và tình trạng học phí.</li>
                <li><strong>Giáo viên:</strong> họ tên, số điện thoại, email, trường, hạng được dạy, biển số và loại xe, ca dạy và đánh giá của học viên.</li>
                <li><strong>Dữ liệu kỹ thuật:</strong> địa chỉ IP, loại thiết bị, phiên bản ứng dụng và nhật ký lỗi. Mật khẩu chỉ được lưu ở dạng đã băm; số điện thoại và CCCD được che trong nhật ký.</li>
            </ul>
            <p>Ứng dụng không hiển thị quảng cáo, không theo dõi bạn trên ứng dụng hay website khác, không đọc danh bạ và không lấy vị trí của thiết bị.@if (config('site.ga_id')) Website có dùng Google Analytics để thống kê lượt truy cập.@endif</p>

            <h2 class="text-xl font-bold text-gray-900 pt-4">2. Mục đích sử dụng</h2>
            <ul>
                <li>Tạo và bảo vệ tài khoản, tư vấn khóa học theo yêu cầu của bạn.</li>
                <li>Lập hồ sơ đào tạo, xếp lịch học, theo dõi tiến độ, học phí và đăng ký sát hạch.</li>
                <li>Gửi thông báo liên quan đến lịch học và tài khoản.</li>
                <li>Phát hiện, sửa lỗi và chống truy cập trái phép.</li>
            </ul>

            <h2 class="text-xl font-bold text-gray-900 pt-4">3. Chia sẻ dữ liệu</h2>
            <p>AMI không bán dữ liệu cá nhân. Dữ liệu chỉ được cung cấp cho:</p>
            <ul>
                <li>Trường đào tạo nơi bạn ghi danh hoặc giảng dạy, và giáo viên phụ trách buổi học của bạn, trong phạm vi cần cho việc đào tạo.</li>
                <li>Cơ quan nhà nước có thẩm quyền khi pháp luật yêu cầu, gồm thủ tục đào tạo và sát hạch lái xe.</li>
                <li>Đơn vị cung cấp hạ tầng lưu trữ cho hệ thống của AMI.</li>
            </ul>
            <p>Khi bạn mở video, bản đồ hoặc Zalo, nội dung được mở bằng dịch vụ của YouTube, Google Maps và Zalo theo chính sách riêng của các bên đó.</p>

            <h2 class="text-xl font-bold text-gray-900 pt-4">4. Bảo vệ và thời gian lưu</h2>
            <ul>
                <li>Giấy tờ học viên nằm trong vùng lưu trữ riêng, chỉ mở được bằng liên kết có thời hạn.</li>
                <li>Nhật ký thao tác trên máy chủ lưu {{ config('logging.channels.audit.days', 90) }} ngày, nhật ký lỗi máy chủ lưu {{ config('logging.channels.error.days', 30) }} ngày.</li>
                <li>Dữ liệu tài khoản được giữ đến khi bạn xóa tài khoản. Hồ sơ đào tạo và học phí được giữ theo thời hạn pháp luật quy định.</li>
            </ul>

            <h2 class="text-xl font-bold text-gray-900 pt-4">5. Quyền của bạn</h2>
            <p>Bạn có quyền xem, sửa, rút lại đồng ý, yêu cầu ngừng xử lý hoặc xóa dữ liệu của mình. Bạn xóa được tài khoản ngay trong ứng dụng hoặc gửi yêu cầu theo hướng dẫn tại trang <a href="{{ route('account-deletion') }}" class="text-red-600 font-bold">Xóa tài khoản</a>.</p>

            <h2 class="text-xl font-bold text-gray-900 pt-4">6. Trẻ em</h2>
            <p>Dịch vụ dành cho người học lái xe, không hướng đến người dưới 16 tuổi. Nếu phát hiện đã nhận dữ liệu của người dưới 16 tuổi, AMI sẽ xóa dữ liệu đó.</p>

            <h2 class="text-xl font-bold text-gray-900 pt-4">7. Liên hệ</h2>
            <p>{{ config('site.company') }}, {{ config('site.address') }}. Điện thoại: {{ config('site.hotline') }}. Email: <a href="mailto:{{ config('site.email') }}" class="text-red-600 font-bold">{{ config('site.email') }}</a>.</p>
            <p>Khi chính sách thay đổi, AMI cập nhật tại trang này và ghi lại ngày cập nhật.</p>
        </div>
    </div>
</section>
@endsection
