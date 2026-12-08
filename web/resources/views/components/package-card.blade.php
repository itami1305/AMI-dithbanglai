@props(['package', 'featured' => false, 'dark' => false, 'first' => false])
<article @class(['package-card', 'package-card--featured' => $featured, 'package-card--dark' => $dark])>
    @if ($featured)<span class="package-card__badge">Đề xuất</span>@endif
    <h2 @class(['text-2xl font-extrabold', 'text-red-700' => $featured])>Gói {{ $package['name'] }}</h2>
    <p class="text-xs mt-3 min-h-[42px]">{{ $package['description'] }}</p>
    <p @class(['package-card__price', 'text-red-700' => $featured])>
        <span class="package-card__amount">{{ number_format($package['price'], 0, ',', '.') }}đ</span>
        <span class="package-card__unit">/ khóa</span>
    </p>
    <a href="{{ route('contact') }}" data-open-modal="register-modal" data-package="Gói {{ $package['name'] }}" class="package-card__button">Đăng ký tư vấn</a>
    <h3 class="package-card__section">{{ $package['label'] }}</h3>
    <ul class="package-card__list">
        @foreach ($package['benefits'] as $benefit)<li>{{ $first ? '✓' : '+' }} {{ $benefit }}</li>@endforeach
    </ul>
    @isset($package['extra_benefits'])
        <h3 class="package-card__section">{{ $package['extra_label'] }}</h3>
        <ul class="package-card__list">
            @foreach ($package['extra_benefits'] as $benefit)<li>+ {{ $benefit }}</li>@endforeach
        </ul>
    @endisset
</article>
