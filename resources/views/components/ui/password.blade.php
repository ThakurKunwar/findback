@props(['name' => 'password', 'label' => 'Password', 'meter' => false, 'hint' => null])
@php($id = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), '-'))
<div x-data="{ show: false, value: '',
    get score() {
        let s = 0;
        if (this.value.length >= 8) s++;
        if (this.value.length >= 12) s++;
        if (/[a-z]/.test(this.value) && /[A-Z]/.test(this.value)) s++;
        if (/\d/.test(this.value) && /[^A-Za-z0-9]/.test(this.value)) s++;
        return this.value.length === 0 ? 0 : Math.max(1, s);
    },
    get words() { return ['', 'Weak', 'Okay', 'Good', 'Strong'][this.score]; }
}">
    <label for="{{ $id }}" class="label">{{ $label }}</label>
    <div class="relative">
        <x-icon name="lock" class="pointer-events-none absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-ink-mute" />
        <input id="{{ $id }}" name="{{ $name }}" :type="show ? 'text' : 'password'" x-on:input="value = $event.target.value"
            {{ $attributes->merge(['class' => 'input pl-11 pr-12 '.($errors->has($name) ? 'border-danger' : '')]) }}>
        <button type="button" x-on:click="show = !show" class="absolute right-2 top-1/2 grid size-8 -translate-y-1/2 place-items-center rounded-lg text-ink-mute hover:bg-forest/5 hover:text-ink" :aria-label="show ? 'Hide password' : 'Show password'">
            <x-icon name="eye" class="size-5" x-show="!show" />
            <x-icon name="eye-off" class="size-5" x-show="show" x-cloak />
        </button>
    </div>
    @if ($meter)
        <div class="mt-2.5" x-show="value.length > 0" x-cloak>
            <div class="flex gap-1.5">
                @foreach ([1, 2, 3, 4] as $bar)
                    <span class="h-1.5 flex-1 rounded-full bg-line transition-colors" :class="score >= {{ $bar }} ? (score <= 1 ? 'bg-danger' : (score === 2 ? 'bg-amber-deep' : 'bg-sage')) : ''"></span>
                @endforeach
            </div>
            <p class="mt-1 text-xs text-ink-soft">Strength: <span class="font-semibold" x-text="words"></span></p>
        </div>
    @endif
    @if ($hint && ! $errors->has($name))<p class="hint">{{ $hint }}</p>@endif
    @error($name)<p class="error-text"><x-icon name="warning" class="size-3.5" />{{ $message }}</p>@enderror
</div>
