@props(['name', 'label' => null, 'type' => 'text', 'hint' => null, 'errorKey' => null, 'icon' => null, 'optional' => false])
@php
    $key = $errorKey ?? $name;
    $id = $attributes->get('id', trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), '-'));
@endphp
<div>
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}@if ($optional)<span class="ml-1 font-normal text-ink-mute">(optional)</span>@endif</label>@endif
    <div class="relative">
        @if ($icon)<x-icon :name="$icon" class="pointer-events-none absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-ink-mute" />@endif
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @error($key) aria-invalid="true" @enderror
            {{ $attributes->except('id')->merge(['class' => 'input '.($icon ? 'pl-11' : '').' '.($errors->has($key) ? 'border-danger' : '')]) }}>
    </div>
    @if ($hint && ! $errors->has($key))<p class="hint">{{ $hint }}</p>@endif
    @error($key)<p class="error-text"><x-icon name="warning" class="size-3.5" />{{ $message }}</p>@enderror
</div>
