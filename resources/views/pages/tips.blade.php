@extends('layouts.app', [
    'title' => 'Mẹo thi lý thuyết bằng lái xe và sa hình',
    'description' => 'Tổng hợp mẹo thi lý thuyết, quy tắc giải sa hình, mẹo 120 tình huống mô phỏng và các lỗi dễ rớt khi thi sa hình.',
    'breadcrumbs' => ['Mẹo ôn thi' => route('tips')],
])

@section('content')
<section class="py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-3xl mx-auto mb-12">
            <span class="text-red-600 font-bold text-sm uppercase tracking-wider">Bí kíp độc quyền AMI</span>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 mt-2">Tổng Hợp Mẹo Thi Lý Thuyết &amp; Sa Hình</h1>
            <p class="text-gray-600 mt-3">Ghi nhớ nhanh 600 câu hỏi lý thuyết và 11 bài thi thực hành sa hình chỉ trong 2 giờ ôn luyện.</p>
        </div>

        {{-- Mẹo quản lý trong Quản trị > Mẹo thi; nội dung đã được SafeHtml lọc khi lưu. --}}
        @if ($tips->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                @foreach ($tips as $tip)
                    <x-tip-card :number="str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT)" :title="$tip->title">
                        <div class="ami-rich">{!! $tip->content !!}</div>
                    </x-tip-card>
                @endforeach
            </div>
        @else
            <p class="text-center text-gray-600">Mẹo thi đang được cập nhật.</p>
        @endif
    </div>
</section>
@include('partials.video-player', ['videos' => $tipVideos, 'sectionId' => 'video-meo-thi', 'title' => \App\Enums\VideoKind::Tip->label()])
@endsection
