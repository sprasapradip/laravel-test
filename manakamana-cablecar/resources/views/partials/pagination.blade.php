@if ($paginator->hasPages())
<nav class="pagination" aria-label="Pagination">
    @if ($paginator->onFirstPage())<span class="btn btn-sm disabled">‹ Prev</span>@else<a class="btn btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Prev</a>@endif
    <span class="muted">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
    @if ($paginator->hasMorePages())<a class="btn btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Next ›</a>@else<span class="btn btn-sm disabled">Next ›</span>@endif
</nav>
@endif
