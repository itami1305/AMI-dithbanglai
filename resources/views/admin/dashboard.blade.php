@extends('admin.layout')
@section('title', 'Tổng quan')
@section('content')
<h1>Quản trị nội dung AMI</h1>
<p>Chọn module trong thanh bên để quản lý nội dung website, ngân hàng đề thi và tài khoản.</p>
<div class="dashboard-grid">
    <a class="dashboard-card" href="{{ route('admin.content.index', 'courses') }}"><span>▣ Nội dung</span><strong>Khóa học &amp; gói học</strong><span>Cập nhật thông tin hiển thị trên website →</span></a>
    <a class="dashboard-card" href="{{ route('admin.content.index', 'classes') }}"><span>◈ Sát hạch</span><strong>Hạng bằng &amp; đề thi</strong><span>Quản lý cấu trúc và thời gian thi →</span></a>
    <a class="dashboard-card" href="{{ route('admin.questions.index') }}"><span>☷ Ngân hàng câu hỏi</span><strong>Chỉnh sửa câu hỏi</strong><span>Nội dung, đáp án và câu điểm liệt →</span></a>
    <a class="dashboard-card" href="{{ route('admin.leads.index') }}"><span>✉ Khách hàng</span><strong>Đăng ký tư vấn</strong><span>Xem các yêu cầu mới →</span></a>
</div>
@endsection
