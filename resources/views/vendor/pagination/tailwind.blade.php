@if ($paginator->hasPages())
<nav class="flex items-center justify-between gap-4 flex-wrap" aria-label="Pagination">
    <p class="text-sm text-gray-500">
        Menampilkan
        <span class="font-medium text-gray-700">{{ $paginator->firstItem() }}</span>–<span class="font-medium text-gray-700">{{ $paginator->lastItem() }}</span>
        dari
        <span class="font-medium text-gray-700">{{ $paginator->total() }}</span>
        data
    </p>

    <div class="inline-flex items-center gap-1">
        {{-- Prev --}}
        @if ($paginator->onFirstPage())
            <span class="pag-btn pag-disabled">&lsaquo;</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="pag-btn">&lsaquo;</a>
        @endif

        {{-- Pages --}}
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="pag-btn pag-disabled">…</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="pag-btn pag-active">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="pag-btn">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Next --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="pag-btn">&rsaquo;</a>
        @else
            <span class="pag-btn pag-disabled">&rsaquo;</span>
        @endif
    </div>
</nav>

<style>
    .pag-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 2rem;
        height: 2rem;
        padding: 0 0.375rem;
        border-radius: 0.375rem;
        font-size: 0.8125rem;
        font-weight: 500;
        color: #374151;
        background: white;
        border: 1px solid #e2e8f0;
        text-decoration: none;
        transition: background 0.1s, color 0.1s;
    }
    .pag-btn:hover { background: #f1f5f9; }
    .pag-active { background: #0f766e !important; color: white !important; border-color: #0f766e !important; }
    .pag-disabled { color: #cbd5e1; cursor: not-allowed; }
</style>
@endif
