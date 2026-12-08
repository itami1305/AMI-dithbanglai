@props(['number', 'title'])
<article class="bg-white p-7 rounded-2xl border border-gray-200 shadow-sm">
    <div class="flex items-center space-x-3 mb-4">
        <span class="w-10 h-10 shrink-0 rounded-lg bg-red-gradient text-white font-bold flex items-center justify-center">{{ $number }}</span>
        <h2 class="text-xl font-bold text-gray-900">{{ $title }}</h2>
    </div>
    {{ $slot }}
</article>
