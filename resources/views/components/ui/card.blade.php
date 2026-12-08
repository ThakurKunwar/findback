@props(['pad' => 'p-5 sm:p-6'])
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-line bg-card shadow-card '.$pad]) }}>{{ $slot }}</div>
