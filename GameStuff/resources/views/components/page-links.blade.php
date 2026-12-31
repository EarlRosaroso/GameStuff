@props(['pages'])

@if ($pages->hasPages())
    <nav class="nav-row" aria-label="Pages">
        @if (!$pages->onFirstPage())
            <a class="nav-btn" href="{{ $pages->previousPageUrl() }}" rel="prev">Previous</a>
        @endif
        <span class="back-link">Page {{ $pages->currentPage() }} of {{ $pages->lastPage() }}</span>
        @if ($pages->hasMorePages())
            <a class="nav-btn" href="{{ $pages->nextPageUrl() }}" rel="next">Next</a>
        @endif
    </nav>
@endif
