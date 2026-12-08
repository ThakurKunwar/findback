@props(['align' => 'right', 'width' => 'w-56'])
<div {{ $attributes->merge(['class' => 'relative']) }} x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false">
    <div x-on:click="open = !open" aria-haspopup="true" x-bind:aria-expanded="open">{{ $trigger }}</div>
    <div x-cloak x-show="open" x-transition.origin.top.duration.150ms x-on:click="open = false"
        class="absolute {{ $align === 'right' ? 'right-0' : 'left-0' }} z-30 mt-2 {{ $width }} rounded-xl border border-line bg-card p-1.5 shadow-pop">
        {{ $slot }}
    </div>
</div>
