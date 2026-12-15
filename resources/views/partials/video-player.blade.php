{{--
    Khung phát video cố định ở trên + danh sách chọn video ở dưới (điều khiển trong resources/js/app.js).
    Cần: $videos (Collection<App\Models\Video>), $sectionId (id duy nhất), $title. Không có video thì không hiện gì.
--}}
@php
    $items = collect($videos ?? [])->map(fn (\App\Models\Video $video): array => [
        'title' => $video->title,
        'id' => $video->youtubeId(),
        'thumb' => $video->thumbnailUrl(),
    ])->values();
    $first = $items->first();
    $headingId = $sectionId.'-title';
@endphp
@if ($items->isNotEmpty())
    <section id="{{ $sectionId }}" class="{{ $class ?? 'ami-container scroll-mt-28 pb-10' }}" aria-labelledby="{{ $headingId }}" data-video-player>
        <h2 id="{{ $headingId }}" class="ami-title">{{ $title }}</h2>

        <div class="ami-vplayer">
            <div class="ami-vplayer__stage" data-video-stage>
                <button type="button" class="ami-vplayer__cover" data-video-cover @unless ($first['id']) disabled @endunless aria-label="Phát video: {{ $first['title'] }}">
                    <img src="{{ $first['thumb'] }}" alt="" width="480" height="360" data-video-cover-img>
                    <span class="ami-video__play" data-video-cover-play @unless ($first['id']) hidden @endunless><x-icon name="play" /></span>
                    <span class="ami-video__soon" data-video-cover-soon @if ($first['id']) hidden @endif>Sắp ra mắt</span>
                </button>
                <div class="ami-vplayer__frame" data-video-frame></div>
                @if ($items->count() > 1)
                    <button type="button" class="ami-vplayer__nav ami-vplayer__nav--prev" data-video-prev aria-label="Video trước"><x-icon name="arrow-left" /></button>
                    <button type="button" class="ami-vplayer__nav ami-vplayer__nav--next" data-video-next aria-label="Video tiếp theo"><x-icon name="arrow-right" /></button>
                @endif
            </div>
            <div class="ami-vplayer__meta">
                <p class="ami-vplayer__title" data-video-current-title aria-live="polite">{{ $first['title'] }}</p>
                @if ($items->count() > 1)
                    <span class="ami-vplayer__count"><span data-video-current-index>1</span> / {{ $items->count() }}</span>
                @endif
            </div>
        </div>

        {{-- Một video thì danh sách chỉ làm nguồn dữ liệu, không hiển thị. --}}
        <ul class="ami-vlist" data-video-list aria-label="Chọn video" @if ($items->count() < 2) hidden @endif>
            @foreach ($items as $index => $video)
                <li>
                    <button type="button" @class(['ami-vlist__item', 'is-active' => $index === 0]) data-video-index="{{ $index }}"
                        @if ($video['id']) data-video-id="{{ $video['id'] }}" @endif
                        data-video-title="{{ $video['title'] }}" data-video-thumb="{{ $video['thumb'] }}"
                        @if ($index === 0) aria-current="true" @endif>
                        <span class="ami-vlist__thumb">
                            <img src="{{ $video['thumb'] }}" alt="" width="480" height="360" loading="lazy">
                            @unless ($video['id'])
                                <span class="ami-vlist__soon">Sắp ra mắt</span>
                            @endunless
                        </span>
                        <span class="ami-vlist__title">{{ $video['title'] }}</span>
                    </button>
                </li>
            @endforeach
        </ul>
    </section>
@endif
