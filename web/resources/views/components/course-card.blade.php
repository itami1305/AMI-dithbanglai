@props(['slug', 'course'])
@php($featured = $course['featured'])
<div @class([
    'bg-white rounded-2xl overflow-hidden card-hover flex flex-col relative',
    'border-2 border-red-600 shadow-xl' => $featured,
    'border border-gray-200 shadow-sm' => ! $featured,
])>
    @if ($featured)
        <div class="bg-red-gradient text-white text-center text-xs font-bold py-1.5 uppercase tracking-wider">
            <x-icon name="star" class="mr-1" /> Khóa học được đăng ký nhiều nhất
        </div>
    @endif
    <div class="p-6 border-b border-gray-100">
        <span class="text-xs font-bold text-red-600 uppercase">{{ $course['kicker'] }}</span>
        <h2 class="text-2xl font-extrabold text-gray-900 mt-1">{{ $course['title'] }}</h2>
        <div class="mt-4 flex items-baseline">
            <span @class(['text-3xl font-extrabold', 'text-red-gradient' => $featured, 'text-red-600' => ! $featured])>{{ number_format($course['price'], 0, ',', '.') }}đ</span>
            <span class="text-sm text-gray-500 ml-2">/ từ (giá minh họa)</span>
        </div>
    </div>
    <div @class(['p-6 flex-grow space-y-3 text-sm', 'text-gray-700' => $featured, 'text-gray-600' => ! $featured])>
        @foreach ($course['features'] as $feature)
            {{-- Nội dung lấy từ config/courses.php nên cho phép thẻ <strong> --}}
            <p><x-icon name="circle-check" class="text-red-600 mr-2" /> {!! $feature !!}</p>
        @endforeach
    </div>
    <div class="p-6 pt-0">
        <a href="{{ route('courses.show', $slug) }}" @class([
            'block text-center w-full rounded-xl font-bold transition',
            'py-3.5 bg-red-gradient text-white shadow-md hover:opacity-95' => $featured,
            'py-3 border-2 border-red-600 text-red-600 hover:bg-red-600 hover:text-white' => ! $featured,
        ])>{{ $course['button'] }}</a>
    </div>
</div>
