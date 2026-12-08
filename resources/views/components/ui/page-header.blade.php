@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => 'Back'])

{{--
  1. If no back URL is provided, it's a root page (like /profile). Render just the title.
  2. If a back URL is provided, we check if it matches the top-level nav (Browse, Claims, My reports).
     - If it DOES match, we hide it on desktop (lg:hidden) because the top nav is already there. We show it on mobile.
     - If it DOES NOT match (e.g., going from a Claim back to a specific Report), we show it everywhere.
--}}

@php
    // Detect if this back link is just a duplicate of the main top navigation
    $topNavRoutes = [route('reports.index'), route('reports.mine'), route('claims.index')];
    $isRedundantOnDesktop = in_array($back, $topNavRoutes);

    // Class to hide on desktop if it's redundant, otherwise show always
    $visibilityClass = $isRedundantOnDesktop ? 'lg:hidden' : '';
@endphp

<div class="mb-6">
    @if ($back)
        <div class="mb-4 {{ $visibilityClass }}">
            <a href="{{ $back }}"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-soft hover:text-ink transition">
                <x-icon name="arrow-left" class="size-4" /> {{ $backLabel }}
            </a>
        </div>
    @endif

    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-ink">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-1 text-ink-soft">{{ $subtitle }}</p>
            @endif
        </div>

        @if (isset($slot) && !$slot->isEmpty())
            <div class="shrink-0">{{ $slot }}</div>
        @endif
    </div>
</div>
