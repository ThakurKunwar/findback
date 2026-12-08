<x-layouts.auth title="Sign in" heading="Welcome back" subheading="Sign in to see your reports and claims.">
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-ui.input name="email" type="email" label="Email" :value="old('email')" required autofocus
            autocomplete="username" />
        <div>
            <x-ui.password name="password" label="Password" required autocomplete="current-password" />
            <div class="mt-2 text-right"><a href="{{ route('password.request') }}"
                    class="text-sm font-medium underline-offset-2 hover:underline">Forgot password?</a></div>
        </div>
        <label class="flex cursor-pointer items-center gap-2.5 text-sm text-ink-soft"><input type="checkbox"
                name="remember" value="1" class="size-4.5 rounded border-line text-forest focus:ring-sage">Keep me
            signed in</label>
        <x-ui.button size="lg" class="w-full">Sign in</x-ui.button>
    </form>
    <x-slot:footer>
        <div class="flex items-center justify-between">
            <span>New here? <a href="{{ route('register') }}"
                    class="font-semibold text-ink underline-offset-2 hover:underline">Create an account</a></span>
            <a href="{{ route('help') }}" class="text-sm font-medium text-ink-mute hover:text-ink">Need help?</a>
        </div>
    </x-slot:footer>
</x-layouts.auth>
