<x-layouts.auth title="Verify your email" heading="Check your email" subheading="Click the link we sent you. You need it to post and claim.">
    <form method="POST" action="{{ route('verification.send') }}">@csrf<x-ui.button size="lg" class="w-full">Resend the link</x-ui.button></form>
    <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<x-ui.button variant="ghost" class="w-full">Sign out</x-ui.button></form>
</x-layouts.auth>
