@php
    $reasons = [
        ['hand-holding-dollar', 'Học phí trọn gói - Không phát sinh', 'Cam kết minh bạch bằng hợp đồng pháp lý. Đã bao gồm lệ phí hồ sơ, xăng xe, sân bãi, giáo viên và lệ phí thi tốt nghiệp.'],
        ['calendar-check', 'Tự chọn lịch học cả Thứ 7 & CN', 'Học viên chủ động đặt lịch thực hành 1 thầy 1 trò theo khung giờ rảnh cá nhân mà không mất thêm phụ phí cuối tuần.'],
        ['laptop-code', 'Công nghệ ôn luyện thông minh', 'Hệ thống thi thử trực tuyến 600 câu hỏi, chấm điểm tự động và kho mẹo ghi nhớ độc quyền giúp bạn tự tin 100%.'],
    ];
@endphp
<div class="bg-gray-50 py-16 border-t border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-12">
            <span class="text-red-600 font-bold text-sm uppercase tracking-wider">Giá trị khác biệt</span>
            <h2 class="text-3xl font-extrabold text-gray-900 mt-2">Tại sao nên chọn {{ config('site.name') }}?</h2>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @foreach ($reasons as [$icon, $title, $text])
                <div class="bg-white p-7 rounded-2xl shadow-sm border border-gray-100">
                    <div class="w-12 h-12 rounded-xl bg-red-gradient text-white flex items-center justify-center text-xl mb-5"><x-icon :name="$icon" /></div>
                    <h3 class="font-bold text-lg text-gray-900 mb-2">{{ $title }}</h3>
                    <p class="text-sm text-gray-600 leading-relaxed">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </div>
</div>
