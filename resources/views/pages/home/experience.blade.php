@php
    $stories = [
        ['car', 'Một buổi học diễn ra thế nào?', 'Xem không gian học, xe tập và quá trình luyện tập thực tế khi có tư liệu xác thực.'],
        ['clipboard-check', 'Ngày thi và kết quả', 'Câu chuyện thi đỗ, thi trượt và cách chuẩn bị lại; không hứa hẹn kết quả chắc chắn.'],
        ['comments', 'Đánh giá của học viên', 'Các nhận xét có nguồn, hạng bằng, khu vực và thời điểm học sẽ được hiển thị tại đây.'],
    ];
@endphp
<section class="ami-container pb-12" aria-labelledby="home-experience-title">
    <h2 id="home-experience-title" class="ami-title">4) Trải nghiệm học &amp; thi</h2>
    <p class="max-w-3xl text-[15px] text-gray-700">Tìm hiểu buổi học thực hành, cách ôn thi và cả trải nghiệm sau khi đỗ hoặc trượt. Video, hình ảnh và đánh giá của học viên sẽ được đăng khi đã xác minh và được đồng ý chia sẻ.</p>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-5">
        @foreach ($stories as [$icon, $title, $text])
            <div class="ami-card">
                <div class="p-5">
                    <x-icon :name="$icon" class="text-2xl text-[#ad0909]" />
                    <p class="mt-3 text-sm text-gray-700">{{ $text }}</p>
                </div>
                <h3 class="ami-card__foot">{{ $title }}</h3>
            </div>
        @endforeach
    </div>
</section>
