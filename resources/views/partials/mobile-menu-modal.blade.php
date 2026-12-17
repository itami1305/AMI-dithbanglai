<div id="mobile-menu" data-modal class="ami-drawer hidden md:hidden" role="dialog" aria-modal="true" aria-label="Danh mục">
    <div class="ami-drawer__panel">
        <div class="ami-drawer__head">
            <img src="{{ $logo }}" alt="{{ config('site.name') }}" class="ami-drawer__logo">
            <button type="button" data-close-modal class="ami-drawer__close" aria-label="Đóng danh mục"><x-icon name="xmark" /></button>
        </div>
        <ul class="ami-drawer__list">
            <li><a href="{{ route('home') }}" data-close-modal @class(['is-active' => request()->routeIs('home')])>Trang chủ</a></li>
            @foreach ($menu as $item)
                <li><a href="{{ $item['href'] }}" data-close-modal @class(['is-active' => $item['current']]) @if ($item['current']) aria-current="page" @endif>{{ $item['label'] }}</a></li>
            @endforeach
        </ul>
        <a href="tel:{{ preg_replace('/\D/', '', $hotline) }}" class="ami-drawer__hotline"><x-icon name="phone" /> Hotline: {{ $hotline }}</a>
    </div>
</div>
