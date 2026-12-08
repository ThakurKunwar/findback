@php
    $item = fn (bool $active): string => 'flex flex-col items-center gap-0.5 py-2 text-[11px] font-medium '.($active ? 'text-ink' : 'text-ink-mute');
@endphp
<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-paper/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-lg md:hidden" aria-label="Mobile" x-data="{ sheet: false }" x-on:keydown.escape.window="sheet = false">
    <div class="mx-auto grid max-w-md grid-cols-5 items-end px-2">
        <a href="{{ route('home') }}" class="{{ $item(request()->routeIs('home')) }}"><x-icon name="home" class="size-6" />Home</a>
        <a href="{{ route('reports.index') }}" class="{{ $item(request()->routeIs('reports.index', 'reports.show')) }}"><x-icon name="search" class="size-6" />Browse</a>
        <div class="flex justify-center">
            @auth
                <button type="button" x-on:click="sheet = true" class="-mt-5 grid size-14 place-items-center rounded-full bg-forest text-paper shadow-lift ring-4 ring-paper" aria-label="Report an item"><x-icon name="plus" class="size-7" /></button>
            @else
                <a href="{{ route('register') }}" class="-mt-5 grid size-14 place-items-center rounded-full bg-forest text-paper shadow-lift ring-4 ring-paper" aria-label="Get started"><x-icon name="plus" class="size-7" /></a>
            @endauth
        </div>
        @auth
            <a href="{{ route('claims.index') }}" class="{{ $item(request()->routeIs('claims.*')) }}"><x-icon name="doc-check" class="size-6" />Claims</a>
            <a href="{{ route('profile.edit') }}" class="{{ $item(request()->routeIs('profile.*')) }}"><x-icon name="user" class="size-6" />Me</a>
        @else
            <a href="{{ route('login') }}" class="{{ $item(request()->routeIs('login')) }}"><x-icon name="logout" class="size-6" />Sign in</a>
            <a href="{{ route('register') }}" class="{{ $item(request()->routeIs('register')) }}"><x-icon name="user" class="size-6" />Join</a>
        @endauth
    </div>

    @auth
        <div x-cloak x-show="sheet" class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-label="Report an item">
            <div class="absolute inset-0 bg-forest/50" x-on:click="sheet = false" x-transition.opacity></div>
            <div class="absolute inset-x-0 bottom-0 rounded-t-3xl bg-card p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] shadow-pop"
                x-show="sheet" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0" x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full">
                <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-line"></div>
                <p class="text-xl font-bold">What happened?</p>
                <div class="mt-4 grid gap-3">
                    <a href="{{ route('reports.create', 'lost') }}" class="flex items-center gap-4 rounded-2xl border border-line bg-paper p-4"><span class="grid size-11 place-items-center rounded-xl bg-clay text-paper"><x-icon name="search" class="size-5.5" /></span><span class="font-semibold">I lost something</span></a>
                    <a href="{{ route('reports.create', 'found') }}" class="flex items-center gap-4 rounded-2xl border border-line bg-paper p-4"><span class="grid size-11 place-items-center rounded-xl bg-forest text-sage"><x-icon name="sparkles" class="size-5.5" /></span><span class="font-semibold">I found something</span></a>
                </div>
            </div>
        </div>
    @endauth
</nav>
