@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'submit', 'icon' => null, 'iconRight' => null])
@php
    $base = 'inline-flex shrink-0 items-center justify-center gap-2 font-semibold transition duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest disabled:pointer-events-none disabled:opacity-50 active:scale-[.98]';

    $sizes = [
        'sm' => 'h-9 rounded-lg px-3 text-sm',
        'md' => 'h-11 rounded-xl px-4 text-sm',
        'lg' => 'h-12 rounded-xl px-6 text-[15px]',
    ];

    $variants = [
        'primary' => 'bg-forest text-paper hover:bg-forest-hover',
        'secondary' => 'border border-forest/30 bg-transparent text-ink hover:border-forest hover:bg-forest/5',
        'sage' => 'bg-sage text-forest hover:bg-sage/80',
        'ghost' => 'text-ink-soft hover:bg-forest/5 hover:text-ink',
        'danger' => 'bg-danger text-paper hover:bg-danger-deep',
        'danger-outline' => 'border border-danger/40 bg-transparent text-danger-deep hover:bg-danger-soft',
        'light' => 'bg-paper text-forest hover:bg-card',
    ];

    $classes = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>@if ($icon)<x-icon :name="$icon" class="size-4.5" />@endif{{ $slot }}@if ($iconRight)<x-icon :name="$iconRight" class="size-4.5" />@endif</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>@if ($icon)<x-icon :name="$icon" class="size-4.5" />@endif{{ $slot }}@if ($iconRight)<x-icon :name="$iconRight" class="size-4.5" />@endif</button>
@endif
