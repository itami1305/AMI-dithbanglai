@php
    // Ảnh cạnh đoạn giới thiệu và ảnh nền mờ của dải giới thiệu: đổi trong Quản trị > Website ("intro_image", "intro_background").
    $introImage = config('site.intro_image') ?: 'images/logo-ami.webp';
    $introBackground = config('site.intro_background') ?: 'images/hero-1120.webp';
@endphp
{{-- Dải giới thiệu như sodepami.vn: ảnh nền mờ toàn bề ngang, chữ bên trái, ảnh lớn bên phải. --}}
<section class="ami-intro-band" style="--intro-bg: url('{{ asset($introBackground) }}')" aria-labelledby="home-intro-title">
    <div class="ami-container ami-intro">
        <h2 id="home-intro-title" class="ami-title ami-intro__title">AMI - Như vậy mới là bạn</h2>
        <p class="ami-intro__text ami-reveal">Ami trong tiếng Pháp có nghĩa là “người bạn”. Slogan “Như vậy mới là bạn” là cam kết {{ config('site.name') }} đồng hành cùng học viên từ buổi học đầu tiên đến ngày nhận bằng, trên nền tảng Chân Thành và Uy Tín.</p>
        <img src="{{ asset($introImage) }}" alt="" loading="lazy" class="ami-intro__img ami-reveal ami-float">
        <a href="{{ route('courses.index') }}" class="ami-btn-dark ami-intro__btn ami-reveal">Khám phá thêm</a>
    </div>
</section>
<div class="ami-container grid gap-3 pb-8 sm:grid-cols-3 md:gap-5 md:pb-10">
    @foreach (['180.000+' => 'Học viên đã tốt nghiệp', '98%' => 'Thi đậu ngay lần đầu', '63' => 'Sân tập liên kết'] as $number => $label)
        <div class="ami-stat rounded-xl bg-white px-4 py-3 shadow-sm sm:px-2 sm:py-5">
            <div class="ami-stat__number">{{ $number }}</div>
            <p class="text-sm font-bold text-gray-700 sm:mt-2">{{ $label }}</p>
        </div>
    @endforeach
</div>
