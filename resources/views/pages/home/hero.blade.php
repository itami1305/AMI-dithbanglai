@php
    // Ảnh hero: đổi trong Quản trị > Website (khóa "hero_image"), mặc định public/assets/banner-hero.jpg.
    $heroImage = config('site.hero_image') ?: 'assets/banner-hero.jpg';
@endphp
<div class="ami-container ami-hero-wrap">
    <section class="ami-hero" aria-labelledby="home-hero-title">
        <h1 id="home-hero-title" class="sr-only">{{ config('site.name') }} – Người bạn đồng hành, an tâm cầm lái</h1>
        <img src="{{ asset($heroImage) }}" width="3297" height="1216" fetchpriority="high" class="ami-hero__img"
             alt="AMI Đi Thi Bằng Lái – Người bạn đồng hành, an tâm cầm lái: vững vàng tay lái, kỹ năng thực tế, hỗ trợ thi đỗ">
    </section>
</div>
