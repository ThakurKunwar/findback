<x-layouts.app title="Help & Support" :noindex="true">
    <div class="mx-auto max-w-2xl py-12" x-data="{ contactOpen: false }">
        <h1 class="text-3xl font-bold tracking-tight text-ink">Help & Support</h1>
        <p class="mt-2 text-ink-soft">Need a hand? We're here to help you get your items back.</p>

        <div class="mt-8 grid gap-6 sm:grid-cols-2">

            {{-- Card 1: Email Support --}}
            <x-ui.card class="flex flex-col space-y-3">
                <div class="flex size-10 items-center justify-center rounded-xl bg-sage-soft text-sage-deep">
                    <x-icon name="mail" class="size-5" />
                </div>
                <h2 class="text-lg font-semibold">Contact Support</h2>
                <p class="text-sm text-ink-soft flex-1">For account issues, appeals, or bugs.</p>

                {{-- The Smart Way: A real button that opens a form --}}
                <button type="button" @click="contactOpen = true"
                    class="mt-2 inline-flex items-center justify-center rounded-xl bg-forest px-4 py-2.5 text-sm font-semibold text-paper transition hover:bg-forest-hover">
                    <x-icon name="chat" class="size-4 mr-2" /> Send a message
                </button>
            </x-ui.card>

            {{-- Card 2: Community Rules --}}
            <x-ui.card class="flex flex-col space-y-3">
                <div class="flex size-10 items-center justify-center rounded-xl bg-sage-soft text-sage-deep">
                    <x-icon name="shield-check" class="size-5" />
                </div>
                <h2 class="text-lg font-semibold">Community Rules</h2>
                <p class="text-sm text-ink-soft flex-1">Read about how we keep FindBack safe.</p>

                <a href="{{ route('guidelines') }}"
                    class="mt-2 inline-flex items-center justify-center rounded-xl border border-line bg-paper px-4 py-2.5 text-sm font-semibold text-ink transition hover:bg-line-soft">
                    Read the guidelines &rarr;
                </a>
            </x-ui.card>
        </div>

        {{-- The 190 IQ Contact Modal --}}
        <template x-teleport="body">
            <div x-show="contactOpen" @keydown.escape.window="contactOpen = false" class="relative z-50" role="dialog"
                aria-modal="true" x-cloak>
                <div x-show="contactOpen" x-transition.opacity class="fixed inset-0 bg-forest/60 backdrop-blur-sm">
                </div>

                <div class="fixed inset-0 z-10 flex min-h-full items-center justify-center p-4">
                    <div x-show="contactOpen" x-transition x-init="$watch('contactOpen', v => document.body.style.overflow = v ? 'hidden' : '')"
                        class="relative w-full max-w-lg rounded-2xl bg-card border border-line p-6 shadow-pop">

                        <div class="flex items-center justify-between mb-5">
                            <h3 class="text-xl font-bold text-ink">Contact Support</h3>
                            <button @click="contactOpen = false" class="text-ink-mute hover:text-ink"><x-icon
                                    name="x" class="size-5" /></button>
                        </div>

                        @if (session('status'))
                            <div class="mb-5 rounded-xl bg-sage-soft p-4 text-sm font-semibold text-sage-deep">
                                {{ session('status') }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('support.store') }}" class="space-y-4">
                            @csrf

                            {{-- Honeypot: Hidden from humans --}}
                            <div class="hidden" aria-hidden="true">
                                <input type="text" name="website" tabindex="-1" autocomplete="off">
                            </div>

                            {{-- Time Trap: Record when the page rendered --}}
                            <input type="hidden" name="rendered_at" value="{{ now()->timestamp }}">

                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-ui.input name="name" label="Your Name" :value="auth()->user()?->name" required />
                                <x-ui.input name="email" type="email" label="Your Email" :value="auth()->user()?->email"
                                    required />
                            </div>
                            <x-ui.textarea name="message" label="How can we help?" rows="4" required />

                            <div class="pt-2 flex justify-end gap-3">
                                <x-ui.button type="button" variant="ghost"
                                    @click="contactOpen = false">Cancel</x-ui.button>
                                <x-ui.button type="submit">Send Message</x-ui.button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-layouts.app>
