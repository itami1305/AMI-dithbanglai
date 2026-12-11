@php
    // Danh sách video lấy từ config('site.videos') (có thể ghi đè trong Quản trị). Chấp nhận link hoặc mã YouTube.
    $videos = collect(config('site.videos', []))->filter(fn ($video) => is_array($video) && filled($video['title'] ?? null))
        ->map(function (array $video): array {
            $id = null;
            if (is_string($video['youtube'] ?? null) && preg_match('~(?:youtu\.be/|v=|embed/|shorts/)?([A-Za-z0-9_-]{11})(?:[?&#].*)?$~', trim($video['youtube']), $m)) {
                $id = $m[1];
            }

            return ['title' => $video['title'], 'id' => $id];
        })->values();
@endphp
@if ($videos->isNotEmpty())
    <section id="video" class="ami-container scroll-mt-28 pb-10" aria-labelledby="home-video-title">
        <div class="flex items-end justify-between gap-3">
            <h2 id="home-video-title" class="ami-title">Video giới thiệu</h2>
            <div class="mb-4 hidden gap-2 sm:flex">
                <button type="button" data-video-prev class="ami-video-nav" aria-label="Video trước"><x-icon name="arrow-left" /></button>
                <button type="button" data-video-next class="ami-video-nav" aria-label="Video tiếp theo"><x-icon name="arrow-right" /></button>
            </div>
        </div>
        <ul class="ami-videos" data-video-track>
            @foreach ($videos as $video)
                <li class="ami-video ami-reveal">
                    @if ($video['id'])
                        <button type="button" class="ami-video__thumb" data-video-id="{{ $video['id'] }}" data-video-title="{{ $video['title'] }}" aria-label="Xem video: {{ $video['title'] }}">
                            <img src="https://i.ytimg.com/vi/{{ $video['id'] }}/hqdefault.jpg" alt="" width="480" height="360" loading="lazy">
                            <span class="ami-video__play"><x-icon name="play" /></span>
                        </button>
                    @else
                        <div class="ami-video__thumb ami-video__thumb--soon">
                            <img src="{{ asset('images/hero-640.webp') }}" alt="" width="640" height="357" loading="lazy">
                            <span class="ami-video__soon">Sắp ra mắt</span>
                        </div>
                    @endif
                    <h3 class="ami-video__title">{{ $video['title'] }}</h3>
                </li>
            @endforeach
        </ul>
    </section>

    <div id="video-modal" data-modal class="fixed inset-0 z-[70] hidden flex items-center justify-center bg-black/80 p-4" role="dialog" aria-modal="true" aria-labelledby="video-modal-title">
        <div class="w-full max-w-3xl">
            <div class="mb-2 flex items-center justify-between gap-3 text-white">
                <p id="video-modal-title" class="font-bold"></p>
                <button type="button" data-close-modal class="text-2xl" aria-label="Đóng video"><x-icon name="xmark" /></button>
            </div>
            <div class="aspect-video w-full bg-black" data-video-frame></div>
        </div>
    </div>
@endif
