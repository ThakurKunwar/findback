@props(['value' => 0, 'label' => null])
@php($bar = $value >= 70 ? 'bg-sage' : ($value >= 40 ? 'bg-amber-deep' : 'bg-danger'))
<div {{ $attributes->merge(['class' => 'flex items-center gap-2']) }}>
    <div class="h-1.5 w-20 overflow-hidden rounded-full bg-line" role="progressbar" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="100"><div class="h-full rounded-full {{ $bar }}" style="width: {{ max(0, min(100, $value)) }}%"></div></div>
    <span class="text-xs font-semibold tabular-nums text-ink-soft">{{ $label ?? $value.'%' }}</span>
</div>
