@props(['title' => null, 'description' => null, 'noindex' => false, 'wide' => false])
<x-layouts.bare :title="$title" :description="$description" :noindex="$noindex">
    <a href="#main" class="sr-only z-[100] rounded-lg bg-forest px-4 py-2 font-semibold text-paper focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Skip to content</a>

    <x-layout.header />

    @auth
        @unless (auth()->user()->hasVerifiedEmail())
            <div class="border-b border-line bg-amber-soft">
                <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-2.5 text-sm text-amber-deep">
                    <p class="font-medium">Verify your email to post and claim.</p>
                    <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="font-semibold underline underline-offset-2">Resend link</button></form>
                </div>
            </div>
        @endunless
    @endauth

    <x-ui.flash />

    <main id="main" class="mx-auto w-full {{ $wide ? 'max-w-7xl' : 'max-w-6xl' }} flex-1 animate-rise px-4 pb-28 pt-8 md:pb-16 md:pt-10">
        {{ $slot }}
    </main>

    <x-layout.footer />
    <x-layout.bottom-nav />
</x-layouts.bare>
