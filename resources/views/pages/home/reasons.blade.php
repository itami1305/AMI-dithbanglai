@php
    $reasons = [
        ['hand-holding-dollar', 'Học phí trọn gói - Không phát sinh', 'Cam kết minh bạch bằng hợp đồng. Đã bao gồm lệ phí hồ sơ, xăng xe, sân bãi, giáo viên và lệ phí thi tốt nghiệp.'],
        ['calendar-check', 'Tự chọn lịch học cả Thứ 7 & CN', 'Học viên chủ động đặt lịch thực hành 1 thầy 1 trò theo khung giờ rảnh mà không mất thêm phụ phí cuối tuần.'],
        ['laptop-code', 'Công nghệ ôn luyện thông minh', 'Thi thử trực tuyến 600 câu hỏi, chấm điểm tự động và kho mẹo ghi nhớ giúp bạn tự tin bước vào kỳ thi.'],
    ];
@endphp
<section class="ami-container pb-10" aria-labelledby="home-reasons-title">
    <h2 id="home-reasons-title" class="ami-title">3) Tại sao nên chọn AMI?</h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        @foreach ($reasons as [$icon, $title, $text])
            <div class="rounded-xl bg-white p-6 shadow-sm border-t-4 border-[#ad0909]">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-[#ad0909] text-xl text-white"><x-icon :name="$icon" /></span>
                    <h3 class="font-bold text-[15px] uppercase text-gray-900">{{ $title }}</h3>
                </div>
                <p class="mt-3 text-sm leading-relaxed text-gray-700">{{ $text }}</p>
            </div>
        @endforeach
    </div>
</section>
