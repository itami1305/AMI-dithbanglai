@php
    $stories = [
        ['car', 'Một buổi học diễn ra thế nào?', 'Xem không gian học, xe tập và quá trình luyện tập thực tế khi có tư liệu xác thực.'],
        ['clipboard-check', 'Ngày thi và kết quả', 'Câu chuyện thi đỗ, thi trượt và cách chuẩn bị lại; không hứa hẹn kết quả chắc chắn.'],
        ['comments', 'Đánh giá của học viên', 'Các nhận xét có nguồn, hạng bằng, khu vực và thời điểm học sẽ được hiển thị tại đây.'],
    ];
@endphp
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="max-w-3xl">
        <span class="text-red-600 font-bold text-sm uppercase tracking-wider">Trải nghiệm học &amp; thi</span>
        <h2 class="text-3xl font-extrabold text-gray-900 mt-2">Xem hành trình thực tế trước khi quyết định</h2>
        <p class="text-gray-600 mt-3">Tìm hiểu buổi học thực hành, cách ôn thi và cả trải nghiệm sau khi đỗ hoặc trượt. Video, hình ảnh và đánh giá của học viên sẽ được đăng khi đã xác minh và được đồng ý chia sẻ.</p>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-8">
        @foreach ($stories as [$icon, $title, $text])
            <div class="rounded-2xl border border-gray-200 p-6 bg-white">
                <x-icon :name="$icon" class="text-2xl text-red-600" />
                <h3 class="font-bold text-lg mt-3">{{ $title }}</h3>
                <p class="text-sm text-gray-600 mt-2">{{ $text }}</p>
            </div>
        @endforeach
    </div>
</div>
