@props(['report'])
@php
    $cover = $report->media->first();
    $isLost = $report->type->value === 'lost';
@endphp
<a href="{{ $report->url() }}" class="group flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-card transition duration-300 hover:-translate-y-0.5 hover:border-forest/40 hover:shadow-lift">
    <div class="relative aspect-[4/3] overflow-hidden bg-line-soft">
        @if ($cover)
            <img src="{{ $cover->url() }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <div class="grid size-full place-items-center text-ink-mute/60" aria-hidden="true"><x-icon name="photo" class="size-12" /></div>
        @endif
        <span class="absolute left-3 top-3 rounded-full px-2.5 py-1 text-xs font-bold tracking-wide {{ $isLost ? 'bg-clay text-paper' : 'bg-forest text-paper' }}">{{ $isLost ? 'LOST' : 'FOUND' }}</span>
    </div>
    <div class="flex flex-1 flex-col gap-2 p-4">
        <h3 class="line-clamp-2 text-base font-semibold leading-snug group-hover:underline">{{ $report->title }}</h3>
        <p class="mt-auto flex items-center gap-1.5 truncate text-[13px] text-ink-soft"><x-icon name="map-pin" class="size-4 shrink-0 text-ink-mute" />{{ $report->location->displayName() }}</p>
        <p class="text-xs text-ink-mute">{{ $report->category->name }} · {{ $report->occurred_on->diffForHumans() }}</p>
    </div>
</a>
