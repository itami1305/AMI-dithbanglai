@props(['href' => null, 'title' => 'AMI ADMIN'])

@if ($href)
    <a {{ $attributes->class(['logo']) }} href="{{ $href }}">
@else
    <div {{ $attributes->class(['logo']) }}>
@endif
    <img class="logo-image" src="{{ asset('images/logo-ami.webp') }}" alt="{{ config('site.name') }}" width="60" height="60">
    <span>{{ $title }}<small>Đi Thi Bằng Lái</small></span>
@if ($href)
    </a>
@else
    </div>
@endif
