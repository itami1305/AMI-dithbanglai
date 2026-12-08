@extends('layouts.app', [
    'title' => 'Chọn gói học bằng lái hạng '.$course['code'],
    'description' => $course['seo'],
    'breadcrumbs' => ['Khóa học' => route('courses.index'), $course['title'] => route('courses.show', $slug)],
])

@section('content')
<section class="py-10 bg-white">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <a href="{{ route('courses.index') }}" class="text-red-700 font-semibold hover:underline"><x-icon name="arrow-left" class="mr-2" />Chọn khóa học khác</a>
        <div class="mt-6 mb-6">
            <h1 class="text-3xl sm:text-4xl font-extrabold text-black">Chọn gói học hạng {{ $course['code'] }}</h1>
            <p class="text-gray-700 mt-2">{{ $course['description'] }}</p>
            <p class="text-gray-700 mt-1 text-sm">Mỗi gói có một bộ quyền lợi riêng. Gói sau bao gồm toàn bộ quyền lợi của gói trước, cộng thêm đặc quyền riêng.</p>
        </div>
        <p class="md:hidden text-center text-sm font-semibold text-red-700 mb-4" aria-hidden="true">Vuốt ngang để so sánh 3 gói <x-icon name="arrow-right" class="ml-1" /></p>
        <div class="package-options" role="region" aria-label="So sánh các gói học" tabindex="0">
            @foreach ($packages as $package)
                <x-package-card :package="$package" :featured="$loop->index === 1" :dark="$loop->index === 2" :first="$loop->first" />
            @endforeach
        </div>
        <p class="text-xs text-gray-500 mt-5">Giá và quyền lợi minh họa; vui lòng xác nhận với tư vấn viên trước khi đăng ký.</p>
    </div>
</section>
@endsection

@push('modals')
    @include('partials.register-modal')
@endpush
