{{-- Phân trang dùng chung cho admin và /giao-vien: mẫu mặc định của $items->links(), khai ở AppServiceProvider. --}}
@if ($paginator->hasPages())
<nav class="pagination" aria-label="Phân trang">
    <p class="pagination-info">Hiển thị {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} trong {{ number_format($paginator->total(), 0, ',', '.') }} mục</p>
    <div class="pagination-pages">
        @if ($paginator->onFirstPage())
            <span class="btn gh sm" aria-disabled="true">‹ Trước</span>
        @else
            <a class="btn gh sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Trước</a>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="pagination-gap" aria-hidden="true">…</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span class="btn sm pagination-number" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="btn gh sm pagination-number" href="{{ $url }}" aria-label="Trang {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        <span class="pagination-current">Trang {{ $paginator->currentPage() }}/{{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a class="btn gh sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Sau ›</a>
        @else
            <span class="btn gh sm" aria-disabled="true">Sau ›</span>
        @endif
    </div>
</nav>
@endif
