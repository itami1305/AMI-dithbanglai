@extends('layouts.app', [
    'title' => 'Khóa học lái xe hạng A1, B, C1/C và học phí',
    'description' => 'Bảng giá khóa đào tạo lái xe tại AMI: hạng A1, hạng B số tự động và số sàn, hạng C1/C. Chọn gói học phù hợp và đăng ký tư vấn.',
    'breadcrumbs' => ['Khóa học' => route('courses.index')],
])

@section('content')
<section class="py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-3xl mx-auto mb-12">
            <span class="bg-red-50 text-red-600 text-xs font-bold px-4 py-1.5 rounded-full uppercase">Bảng giá ưu đãi 2026</span>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 mt-3">Các Khóa Đào Tạo Lái Xe Tại AMI</h1>
            <p class="text-gray-600 mt-3">Hỗ trợ trả góp học phí 0% lãi suất – Chia làm 2 đến 3 đợt đóng linh hoạt.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @foreach ($courses as $slug => $course)
                <x-course-card :slug="$slug" :course="$course" />
            @endforeach
        </div>
    </div>
</section>
@endsection
