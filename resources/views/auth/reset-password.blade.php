<x-layouts.auth title="New password" heading="Choose a new password">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-ui.input name="email" type="email" label="Email" :value="old('email', $email)" required />
        <x-ui.password name="password" label="New password" :meter="true" required autocomplete="new-password" />
        <x-ui.password name="password_confirmation" label="Confirm password" required autocomplete="new-password" />
        <x-ui.button size="lg" class="w-full">Save password</x-ui.button>
    </form>
</x-layouts.auth>
