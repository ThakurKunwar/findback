@props(['light' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    <svg viewBox="0 0 32 32" class="size-7 shrink-0" aria-hidden="true">
        <rect width="32" height="32" rx="9" fill="{{ $light ? '#F4EFE7' : '#18231B' }}" />
        <path d="M16 26s-7.5-6.1-7.5-12a7.5 7.5 0 1 1 15 0c0 5.9-7.5 12-7.5 12Z" fill="{{ $light ? '#18231B' : '#A8B77C' }}" />
        <circle cx="16" cy="14" r="2.8" fill="{{ $light ? '#A8B77C' : '#18231B' }}" />
    </svg>
    <span class="text-lg font-bold tracking-tight {{ $light ? 'text-paper' : 'text-ink' }}">{{ config('app.name') }}</span>
</span>
