@props(['name', 'label' => null, 'hint' => null, 'errorKey' => null, 'optional' => false])
@php
    $key = $errorKey ?? $name;
    $id = $attributes->get('id', trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), '-'));
@endphp
<div>
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}@if ($optional)<span class="ml-1 font-normal text-ink-mute">(optional)</span>@endif</label>@endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="3" {{ $attributes->except('id')->merge(['class' => 'textarea']) }}>{{ $slot }}</textarea>
    @if ($hint && ! $errors->has($key))<p class="hint">{{ $hint }}</p>@endif
    @error($key)<p class="error-text"><x-icon name="warning" class="size-3.5" />{{ $message }}</p>@enderror
</div>
