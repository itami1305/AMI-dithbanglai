<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">
<head>
    @include('partials.meta')
    @vite(array_merge(['resources/css/app.css', 'resources/js/app.js'], $scripts ?? []))
    @include('partials.analytics')
</head>
<body class="bg-white text-gray-800 font-sans min-h-screen flex flex-col pb-[60px] md:pb-0">
    @include('partials.header')

    <main class="flex-grow">
        @include('partials.flash')
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.contact-modal')
    @stack('modals')
</body>
</html>
