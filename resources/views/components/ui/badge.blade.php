@props(['tone' => 'ink', 'dot' => false])
@php
    $tones = [
        'sage' => ['bg-sage-soft text-sage-deep', 'bg-sage'],
        'clay' => ['bg-clay-soft text-clay-deep', 'bg-clay'],
        'amber' => ['bg-amber-soft text-amber-deep', 'bg-amber-deep'],
        'forest' => ['bg-forest text-paper', 'bg-sage'],
        'danger' => ['bg-danger-soft text-danger-deep', 'bg-danger'],
        'ink' => ['bg-line-soft text-ink-soft', 'bg-ink-mute'],
        'outline' => ['border border-line text-ink-soft', 'bg-ink-mute'],
    ];
    [$colours, $dotColour] = $tones[$tone] ?? $tones['ink'];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold '.$colours]) }}>@if ($dot)<span class="size-1.5 rounded-full {{ $dotColour }}"></span>@endif{{ $slot }}</span>
