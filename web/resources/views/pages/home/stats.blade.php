<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-8 text-center divide-y sm:divide-y-0 sm:divide-x divide-gray-200">
        @foreach (['180.000+' => 'Học viên đã tốt nghiệp', '98%' => 'Tỉ lệ thi đậu ngay lần đầu', '63' => 'Sân tập liên kết toàn quốc'] as $number => $label)
            <div @class(['pt-4 sm:pt-0' => $loop->first, 'pt-6 sm:pt-0' => ! $loop->first])>
                <div class="text-4xl sm:text-5xl font-extrabold text-red-gradient">{{ $number }}</div>
                <p class="text-gray-600 font-semibold mt-2">{{ $label }}</p>
            </div>
        @endforeach
    </div>
</div>
