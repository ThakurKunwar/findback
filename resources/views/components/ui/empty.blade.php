@props(['icon' => 'search', 'title', 'text' => null])
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-dashed border-line px-6 py-14 text-center']) }}>
    <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-sage-soft text-sage-deep"><x-icon :name="$icon" class="size-6" /></span>
    <h3 class="mt-4 text-lg font-semibold">{{ $title }}</h3>
    @if ($text)<p class="mx-auto mt-1 max-w-sm text-sm text-ink-soft">{{ $text }}</p>@endif
    @if (trim((string) $slot) !== '')<div class="mt-5 flex flex-wrap justify-center gap-2">{{ $slot }}</div>@endif
</div>
