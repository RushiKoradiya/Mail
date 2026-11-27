@if ($paginator->hasPages())
    <nav class="pagination">
        @if ($paginator->onFirstPage())
            <span class="button button-ghost disabled">Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="button button-ghost">Previous</a>
        @endif

        <span class="muted">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="button button-ghost">Next</a>
        @else
            <span class="button button-ghost disabled">Next</span>
        @endif
    </nav>
@endif
