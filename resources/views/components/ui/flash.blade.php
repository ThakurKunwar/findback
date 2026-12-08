@php
    $toasts = [];
    if (session('status')) { $toasts[] = ['kind' => 'ok', 'text' => session('status')]; }
    if ($errors->has('domain')) { $toasts[] = ['kind' => 'error', 'text' => $errors->first('domain')]; }
@endphp
@if ($toasts !== [])
    <div class="pointer-events-none fixed inset-x-0 top-20 z-[60] flex flex-col items-center gap-2 px-4" role="region" aria-label="Messages">
        @foreach ($toasts as $toast)
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 6500)" x-show="show"
                x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="-translate-y-3 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
                x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-2xl border bg-card p-4 shadow-pop {{ $toast['kind'] === 'ok' ? 'border-sage' : 'border-danger/50' }}" role="{{ $toast['kind'] === 'ok' ? 'status' : 'alert' }}">
                <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full {{ $toast['kind'] === 'ok' ? 'bg-sage text-forest' : 'bg-danger-soft text-danger-deep' }}"><x-icon :name="$toast['kind'] === 'ok' ? 'check' : 'warning'" class="size-3.5" /></span>
                <p class="flex-1 text-sm font-medium">{{ $toast['text'] }}</p>
                <button type="button" x-on:click="show = false" class="text-ink-mute hover:text-ink" aria-label="Dismiss"><x-icon name="x" class="size-4" /></button>
            </div>
        @endforeach
    </div>
@endif
