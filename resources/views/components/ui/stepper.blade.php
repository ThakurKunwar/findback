@props(['steps', 'current' => 0])
<ol {{ $attributes->merge(['class' => 'flex w-full items-start']) }}>
    @foreach ($steps as $i => $label)
        @php($state = $i < $current ? 'done' : ($i === $current ? 'current' : 'todo'))
        <li class="relative flex flex-1 flex-col items-center text-center {{ $loop->last ? '' : 'after:absolute after:left-1/2 after:top-3.5 after:h-px after:w-full '.($i < $current ? 'after:bg-forest' : 'after:bg-line') }}">
            <span class="relative z-10 grid size-7 place-items-center rounded-full text-xs font-bold ring-4 ring-card {{ $state === 'done' ? 'bg-forest text-paper' : ($state === 'current' ? 'bg-sage text-forest' : 'bg-line-soft text-ink-mute') }}">
                @if ($state === 'done')<x-icon name="check" class="size-3.5" />@else{{ $i + 1 }}@endif
            </span>
            <span class="mt-2 text-xs font-medium leading-tight {{ $state === 'todo' ? 'text-ink-mute' : 'text-ink' }}">{{ $label }}</span>
        </li>
    @endforeach
</ol>
