@if ($paginator->hasPages())
    <nav class="pagination" role="navigation" aria-label="Phân trang">
        @if ($paginator->onFirstPage())
            <span class="page page-disabled">‹ Trước</span>
        @else
            <a class="page" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Trước</a>
        @endif

        @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
            @if ($page == $paginator->currentPage())
                <span class="page page-current" aria-current="page">{{ $page }}</span>
            @else
                <a class="page" href="{{ $url }}">{{ $page }}</a>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="page" href="{{ $paginator->nextPageUrl() }}" rel="next">Sau ›</a>
        @else
            <span class="page page-disabled">Sau ›</span>
        @endif
    </nav>
@endif
