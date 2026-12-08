<x-layouts.auth title="Reset password" heading="Reset your password" subheading="We'll email you a link.">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-ui.input name="email" type="email" label="Email" :value="old('email')" required autofocus />
        <x-ui.button size="lg" class="w-full">Send link</x-ui.button>
    </form>
    <x-slot:footer><a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 font-semibold text-ink hover:underline"><x-icon name="arrow-left" class="size-4" />Back to sign in</a></x-slot:footer>
</x-layouts.auth>
