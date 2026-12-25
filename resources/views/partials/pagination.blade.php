@if ($paginator->hasPages())
    <nav class="library-pagination" aria-label="{{ __('pagination.label') }}">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true">{{ __('pagination.previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('pagination.previous') }}</a>
        @endif

        <p aria-current="page">{{ __('pagination.page', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</p>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('pagination.next') }}</a>
        @else
            <span aria-disabled="true">{{ __('pagination.next') }}</span>
        @endif
    </nav>
@endif
