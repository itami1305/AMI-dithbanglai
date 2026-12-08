@php
    $pageTitle = isset($title) ? $title.' | '.config('site.name') : config('site.title');
    $pageDescription = $description ?? config('site.description');
    $pageUrl = $canonical ?? url()->current();
    $robots = config('site.indexable') && ($index ?? true) ? 'index, follow, max-image-preview:large' : 'noindex, nofollow';

    $schema = [[
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => config('site.name'),
        'url' => route('home'),
        'logo' => asset('images/logo-ami.png'),
    ]];

    if (isset($breadcrumbs)) {
        $position = 0;
        $schema[] = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect(['Trang chủ' => route('home')] + $breadcrumbs)
                ->map(function ($url, $name) use (&$position) {
                    return ['@type' => 'ListItem', 'position' => ++$position, 'name' => $name, 'item' => $url];
                })->values()->all(),
        ];
    }
@endphp
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $pageDescription }}">
<meta name="robots" content="{{ $robots }}">
<link rel="canonical" href="{{ $pageUrl }}">
<meta name="theme-color" content="#ad0909">
<meta name="csrf-token" content="{{ csrf_token() }}">
@if (config('site.google_site_verification'))
<meta name="google-site-verification" content="{{ config('site.google_site_verification') }}">
@endif

<meta property="og:type" content="website">
<meta property="og:locale" content="vi_VN">
<meta property="og:site_name" content="{{ config('site.name') }}">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $pageDescription }}">
<meta property="og:url" content="{{ $pageUrl }}">
<meta property="og:image" content="{{ asset('images/og-cover.jpg') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $pageTitle }}">
<meta name="twitter:description" content="{{ $pageDescription }}">
<meta name="twitter:image" content="{{ asset('images/og-cover.jpg') }}">

<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

@foreach ($schema as $block)
<script type="application/ld+json">{!! json_encode($block, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endforeach
