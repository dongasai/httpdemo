@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="pagination-nav">
        <ul class="pagination-list">
            @if ($paginator->onFirstPage())
                <li class="pagination-item pagination-disabled">上一页</li>
            @else
                <li class="pagination-item">
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev">上一页</a>
                </li>
            @endif

            {{-- 页码显示 --}}
            @for ($i = 1; $i <= $paginator->lastPage(); $i++)
                @if ($i == $paginator->currentPage())
                    <li class="pagination-item pagination-active">{{ $i }}</li>
                @elseif ($i == 1 || $i == $paginator->lastPage() || ($i >= $paginator->currentPage() - 2 && $i <= $paginator->currentPage() + 2))
                    <li class="pagination-item">
                        <a href="{{ $paginator->url($i) }}">{{ $i }}</a>
                    </li>
                @elseif ($i == $paginator->currentPage() - 3 || $i == $paginator->currentPage() + 3)
                    <li class="pagination-item pagination-ellipsis">...</li>
                @endif
            @endfor

            @if ($paginator->hasMorePages())
                <li class="pagination-item">
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next">下一页</a>
                </li>
            @else
                <li class="pagination-item pagination-disabled">下一页</li>
            @endif
        </ul>

        <p class="pagination-info">
            显示 {{ $paginator->firstItem() ?? 0 }} 到 {{ $paginator->lastItem() ?? 0 }} 条，
            共 {{ $paginator->total() }} 条结果
        </p>
    </nav>
@endif