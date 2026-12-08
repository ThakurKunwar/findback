@props(['title' => null, 'heading', 'subheading' => null])
<x-layouts.bare :title="$title" :noindex="true">
    <x-ui.flash />
    <div class="grid flex-1 lg:grid-cols-[5fr_6fr]">
        <aside class="relative hidden flex-col justify-between bg-forest p-12 text-paper lg:flex">
            <a href="{{ route('home') }}"><x-brand.logo :light="true" /></a>
            <div class="max-w-sm">
                <p class="text-5xl font-bold leading-[1.05] tracking-tight text-paper">Get it <span class="text-sage">back.</span></p>
                <ul class="mt-8 space-y-4 text-paper/80">
                    <li class="flex items-center gap-3"><x-icon name="lock" class="size-5 text-sage" />Private questions protect every find</li>
                    <li class="flex items-center gap-3"><x-icon name="sparkles" class="size-5 text-sage" />Matches that explain themselves</li>
                    <li class="flex items-center gap-3"><x-icon name="check-circle" class="size-5 text-sage" />A code confirms the handover</li>
                </ul>
            </div>
            <p class="text-sm text-paper/50">Free. Your phone number is never public.</p>
        </aside>

        <main class="flex flex-col px-6 py-8 sm:px-12">
            <a href="{{ route('home') }}" class="lg:hidden"><x-brand.logo /></a>
            <div class="mx-auto flex w-full max-w-sm flex-1 flex-col justify-center py-10">
                <div class="animate-rise">
                    <h1 class="text-3xl font-bold sm:text-4xl">{{ $heading }}</h1>
                    @if ($subheading)<p class="mt-2 text-ink-soft">{{ $subheading }}</p>@endif
                    <div class="mt-8">{{ $slot }}</div>
                </div>
            </div>
            @isset($footer)<p class="text-center text-sm text-ink-soft">{{ $footer }}</p>@endisset
        </main>
    </div>
</x-layouts.bare>
