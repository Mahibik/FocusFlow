@if ($paginator->hasPages())
    <nav class="ff-pager" role="navigation" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" aria-label="Previous page"><x-icon name="chevron-left" :size="16" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page"><x-icon name="chevron-left" :size="16" /></a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span aria-hidden="true">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="Go to page {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page"><x-icon name="chevron-right" :size="16" /></a>
        @else
            <span aria-disabled="true" aria-label="Next page"><x-icon name="chevron-right" :size="16" /></span>
        @endif
    </nav>
@endif
