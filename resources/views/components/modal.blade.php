@props(['id', 'title', 'subtitle' => null, 'open' => false, 'width' => 'max-w-md'])
<div id="{{ $id }}" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title" data-modal @class(['fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4', 'hidden' => ! $open])>
    <div class="bg-white rounded-2xl {{ $width }} w-full max-h-[90vh] overflow-y-auto shadow-2xl animate-fade-in">
        <div class="bg-red-gradient text-white p-5 flex justify-between items-center">
            <div>
                <p id="{{ $id }}-title" class="font-extrabold text-lg">{{ $title }}</p>
                @if ($subtitle)<p class="text-xs text-red-100">{{ $subtitle }}</p>@endif
            </div>
            <button type="button" data-close-modal aria-label="Đóng" class="text-white/80 hover:text-white text-xl"><x-icon name="xmark" /></button>
        </div>
        {{ $slot }}
    </div>
</div>
