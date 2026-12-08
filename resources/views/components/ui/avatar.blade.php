@props(['name' => '?', 'size' => 'md'])
@php
    $palette = ['bg-sage-soft text-sage-deep', 'bg-clay-soft text-clay-deep', 'bg-amber-soft text-amber-deep', 'bg-line-soft text-ink-soft'];
    $colour = $palette[crc32($name) % count($palette)];
    $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $sizes = ['sm' => 'size-7 text-[11px]', 'md' => 'size-9 text-sm', 'lg' => 'size-12 text-base', 'xl' => 'size-16 text-xl'];
@endphp
<span {{ $attributes->merge(['class' => 'inline-grid shrink-0 place-items-center rounded-full font-semibold '.$colour.' '.($sizes[$size] ?? $sizes['md'])]) }} aria-hidden="true">{{ $initials ?: '?' }}</span>
