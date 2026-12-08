<x-layouts.app title="Community Guidelines" :noindex="true">
    <div class="mx-auto max-w-2xl py-12">
        <a href="{{ route('help') }}"
            class="mb-6 inline-flex items-center gap-1.5 text-sm font-medium text-ink-soft hover:text-ink">
            <x-icon name="arrow-left" class="size-4" /> Back to Help
        </a>

        <h1 class="text-3xl font-bold tracking-tight text-ink">Community Guidelines</h1>
        <p class="mt-2 text-ink-soft">Our goal is to make returning lost items safe, fast, and easy for everyone.</p>

        <div class="mt-10 space-y-8 text-ink-soft leading-relaxed">
            <section>
                <h2 class="text-lg font-semibold text-ink">1. Be honest</h2>
                <p class="mt-2">Only claim items that truly belong to you. Lying to take someone else's property is
                    theft and will result in a permanent ban.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-ink">2. Keep it public</h2>
                <p class="mt-2">Never post personal information (phone numbers, home addresses, ID numbers) in the
                    public description. Use the private verification questions to prove ownership safely.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-ink">3. Meet safely</h2>
                <p class="mt-2">When arranging a handover, meet in a busy public place during daylight. Never send
                    your handover code in the chat—only show it in person once you have the item.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-ink">4. Report bad actors</h2>
                <p class="mt-2">If you see a suspicious post or someone asks you for money to return an item, use the
                    "Report a problem" button immediately.</p>
            </section>
        </div>
    </div>
</x-layouts.app>
