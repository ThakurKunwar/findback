<footer class="mt-auto hidden border-t border-line md:block">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-6 px-4 py-6 text-sm text-ink-soft">
        <x-brand.logo />
        <nav class="flex items-center gap-6" aria-label="Footer">
            <a href="{{ route('reports.index') }}" class="hover:text-ink">Browse</a>
            <a href="{{ route('reports.index', ['type' => 'lost']) }}" class="hover:text-ink">Lost</a>
            <a href="{{ route('reports.index', ['type' => 'found']) }}" class="hover:text-ink">Found</a>
        </nav>
        <p class="text-ink-mute">© {{ now()->year }} {{ config('app.name') }}</p>
    </div>
</footer>
