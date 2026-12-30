@if ($paginator->hasPages())
    <nav class="flex items-center gap-2 border-t border-line px-3.5 py-2 text-soft" aria-label="Pages">
        <span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }} · {{ number_format($paginator->total()) }} in total</span>
        <span class="ml-auto flex gap-2">
            @if ($paginator->previousPageUrl()) <a class="btn btn-sm" rel="prev" href="{{ $paginator->previousPageUrl() }}">Previous</a> @endif
            @if ($paginator->nextPageUrl()) <a class="btn btn-sm" rel="next" href="{{ $paginator->nextPageUrl() }}">Next</a> @endif
        </span>
    </nav>
@endif
