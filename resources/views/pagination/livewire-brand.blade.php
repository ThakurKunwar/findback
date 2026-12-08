@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex items-center justify-between gap-3">
        <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" @disabled($paginator->onFirstPage()) class="inline-flex h-10 items-center gap-2 rounded-xl border border-forest/30 px-4 text-sm font-semibold hover:bg-forest/5 disabled:cursor-not-allowed disabled:border-line disabled:text-ink-mute/60 disabled:hover:bg-transparent"><x-icon name="arrow-left" class="size-4" />Previous</button>
        <p class="text-sm text-ink-soft">Page <span class="font-semibold text-ink">{{ $paginator->currentPage() }}</span> of {{ $paginator->lastPage() }}</p>
        <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" @disabled(! $paginator->hasMorePages()) class="inline-flex h-10 items-center gap-2 rounded-xl border border-forest/30 px-4 text-sm font-semibold hover:bg-forest/5 disabled:cursor-not-allowed disabled:border-line disabled:text-ink-mute/60 disabled:hover:bg-transparent">Next<x-icon name="arrow-right" class="size-4" /></button>
    </nav>
@endif
