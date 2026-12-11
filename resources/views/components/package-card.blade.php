@props(['package', 'featured' => false, 'dark' => false, 'first' => false])
<article @class(['package-card', 'package-card--featured' => $featured, 'package-card--dark' => $dark])>
    @if ($featured)<span class="package-card__badge">Đề xuất</span>@endif
    <h2 @class(['text-2xl font-extrabold', 'text-red-700' => $featured])>Gói {{ $package['name'] }}</h2>
    <p class="mt-3 h-12 text-xs leading-4 line-clamp-3">{{ $package['description'] }}</p>
    <p @class(['package-card__price', 'text-red-700' => $featured])>
        <span class="package-card__amount">{{ number_format($package['price'], 0, ',', '.') }}đ</span>
        <span class="package-card__unit">/ khóa</span>
    </p>
    <a href="{{ route('contact') }}" data-open-modal="register-modal" data-package="Gói {{ $package['name'] }}" class="package-card__button">Đăng ký tư vấn</a>
    @foreach ($package['benefit_groups'] as $group)
        @if ($group['label'] !== '')<h3 class="package-card__section">{{ $group['label'] }}</h3>@endif
        <ul class="package-card__list">
            @foreach ($group['items'] as $benefit)<li>{{ $first && $loop->parent->first ? '✓' : '+' }} {{ $benefit }}</li>@endforeach
        </ul>
    @endforeach
</article>
