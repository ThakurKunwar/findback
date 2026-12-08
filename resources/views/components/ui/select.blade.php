@props(['name', 'label' => null, 'errorKey' => null, 'hint' => null])
@php
    $key = $errorKey ?? $name;
    $id = $attributes->get('id', trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), '-'));
@endphp
<div>
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}</label>@endif
    <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->except('id')->merge(['class' => 'select']) }}>{{ $slot }}</select>
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
    @error($key)<p class="error-text"><x-icon name="warning" class="size-3.5" />{{ $message }}</p>@enderror
</div>
