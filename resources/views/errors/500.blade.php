<x-layouts.bare title="Something went wrong" :noindex="true">
    <main class="grid flex-1 place-items-center px-6 py-16">
        <div class="max-w-sm text-center">
            <a href="{{ url('/') }}" class="inline-block"><x-brand.logo /></a>
            <p class="mt-12 text-8xl font-bold tracking-tight">500</p>
            <h1 class="mt-2 text-2xl font-bold">Something went wrong</h1>
            <p class="mt-2 text-ink-soft">That's on us. Please try again soon.</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <x-ui.button href="{{ url('/') }}">Back home</x-ui.button>
                <x-ui.button variant="secondary" href="{{ url('/reports') }}">Browse reports</x-ui.button>
            </div>
        </div>
    </main>
</x-layouts.bare>
