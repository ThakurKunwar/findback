<x-layouts.auth title="Create account" heading="Create your account" subheading="Free. It takes a minute.">
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        {{-- The invinsible trap called honeypot --}}
        <div class="hidden" aria-hidden="true">
            <input type="text" name="website" tabindex="-1" autocomplete="off">
        </div>

        <x-ui.input name="name" label="Full name" :value="old('name')" required autofocus autocomplete="name" />
        <x-ui.input name="email" type="email" label="Email" :value="old('email')" required autocomplete="username"
            hint="Never shown publicly." />
        <x-ui.input name="phone" type="tel" label="Phone" :optional="true" :value="old('phone')" autocomplete="tel"
            hint="Never shown publicly." />
        <x-ui.password name="password" label="Password" :meter="true" required autocomplete="new-password" />
        <x-ui.password name="password_confirmation" label="Confirm password" required autocomplete="new-password" />
        <x-ui.button size="lg" class="w-full">Create account</x-ui.button>
    </form>

    <x-slot:footer>
        <div class="flex items-center justify-between">
            <span>Have an account? <a href="{{ route('login') }}"
                    class="font-semibold text-ink underline-offset-2 hover:underline">Sign in</a></span>
            <a href="{{ route('help') }}" class="text-sm font-medium text-ink-mute hover:text-ink">Need help?</a>
        </div>
    </x-slot:footer>
</x-layouts.auth>
