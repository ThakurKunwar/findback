@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex items-center justify-between gap-3">
        @if ($paginator->onFirstPage())
            <span class="inline-flex h-10 items-center gap-2 rounded-xl border border-line px-4 text-sm font-semibold text-ink-mute/60"><x-icon name="arrow-left" class="size-4" />Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex h-10 items-center gap-2 rounded-xl border border-forest/30 px-4 text-sm font-semibold hover:bg-forest/5"><x-icon name="arrow-left" class="size-4" />Previous</a>
        @endif
        <p class="text-sm text-ink-soft">Page <span class="font-semibold text-ink">{{ $paginator->currentPage() }}</span> of {{ $paginator->lastPage() }}</p>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex h-10 items-center gap-2 rounded-xl border border-forest/30 px-4 text-sm font-semibold hover:bg-forest/5">Next<x-icon name="arrow-right" class="size-4" /></a>
        @else
            <span class="inline-flex h-10 items-center gap-2 rounded-xl border border-line px-4 text-sm font-semibold text-ink-mute/60">Next<x-icon name="arrow-right" class="size-4" /></span>
        @endif
    </nav>
@endif
