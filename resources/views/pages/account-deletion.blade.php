@extends('layouts.app', [
    'title' => 'Xóa tài khoản ứng dụng',
    'description' => 'Cách xóa tài khoản và dữ liệu trên ứng dụng AMI đi thi bằng lái, dữ liệu nào bị xóa và dữ liệu nào được giữ lại.',
    'breadcrumbs' => ['Xóa tài khoản' => route('account-deletion')],
])

@section('content')
<section class="py-14">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-extrabold text-gray-900 mb-6">Xóa tài khoản ứng dụng AMI đi thi bằng lái</h1>
        <div class="ami-rich">
            <p>Trang này dành cho người dùng ứng dụng <strong>AMI đi thi bằng lái</strong> của {{ config('site.company') }}.</p>

            <h2 class="text-xl font-bold text-gray-900 pt-4">Cách 1: Xóa ngay trong ứng dụng</h2>
            <ol>
                <li>Đăng nhập, mở menu và chọn <strong>Hồ sơ cá nhân</strong>.</li>
                <li>Kéo xuống cuối màn, chọn <strong>Xóa tài khoản</strong>.</li>
                <li>Nhập mật khẩu và xác nhận. Tài khoản bị xóa ngay và không khôi phục được.</li>
            </ol>
            <p>Giáo viên đang chờ duyệt thấy nút <strong>Xóa tài khoản</strong> ngay ở màn trạng thái hồ sơ.</p>

            <h2 class="text-xl font-bold text-gray-900 pt-4">Cách 2: Gửi yêu cầu khi không còn ứng dụng</h2>
            <p>Gửi email tới <a href="mailto:{{ config('site.email') }}?subject={{ rawurlencode('Yêu cầu xóa tài khoản ứng dụng') }}" class="text-red-600 font-bold">{{ config('site.email') }}</a> hoặc gọi {{ config('site.hotline') }}, cho biết họ tên, số điện thoại đăng nhập và vai trò (học viên hoặc giáo viên). AMI gọi lại số đó để xác minh và xóa trong vòng 30 ngày.</p>

            <h2 class="text-xl font-bold text-gray-900 pt-4">Dữ liệu bị xóa</h2>
            <ul>
                <li>Tài khoản đăng nhập, mật khẩu, mọi phiên đăng nhập và thông báo trong ứng dụng.</li>
                <li>Học viên: kết quả ôn câu hỏi và bài thi thử. Các buổi chưa học được hủy.</li>
                <li>Giáo viên: số điện thoại, email, thông tin xe. Các ca chưa dạy được hủy. Nếu chưa từng dạy buổi nào, toàn bộ hồ sơ giáo viên bị xóa.</li>
            </ul>

            <h2 class="text-xl font-bold text-gray-900 pt-4">Dữ liệu được giữ lại</h2>
            <ul>
                <li>Hồ sơ học viên, giấy tờ đã nộp, kết quả buổi học, kết quả thi và học phí: giữ theo thời hạn pháp luật về đào tạo lái xe và kế toán quy định.</li>
                <li>Họ tên giáo viên gắn với buổi đã dạy, để tra cứu kết quả đào tạo của học viên.</li>
                <li>Nhật ký thao tác trên máy chủ: tự xóa sau {{ config('logging.channels.audit.days', 90) }} ngày.</li>
            </ul>
            <p>Muốn xóa cả phần được giữ lại, hãy gửi yêu cầu theo Cách 2; AMI sẽ xóa những gì pháp luật không bắt buộc lưu. Xem thêm <a href="{{ route('privacy') }}" class="text-red-600 font-bold">Chính sách bảo mật</a>.</p>
        </div>
    </div>
</section>
@endsection
