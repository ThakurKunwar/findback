<x-layouts.auth title="Account Suspended" heading="Account Suspended"
    subheading="Your account has been temporarily restricted.">
    <div class="rounded-xl border border-danger/30 bg-danger-soft p-4 text-sm text-danger-deep mb-6">
        <p class="font-semibold flex items-center gap-2">
            <x-icon name="warning" class="size-5" /> Why is this happening?
        </p>
        <p class="mt-2">An administrator has suspended your account.</p>
        @if (session('reason'))
            <p class="mt-2 font-medium bg-white/50 p-2 rounded-lg border border-danger/20">
                Reason: {{ session('reason') }}
            </p>
        @endif
    </div>

    <div class="space-y-3">
        <x-ui.button size="lg" class="w-full" href="mailto:appeals@findback.test?subject=Account Appeal">Appeal via
            Email</x-ui.button>

        <a href="{{ route('login') }}" class="block">
            <x-ui.button variant="ghost" class="w-full">Back to Sign In</x-ui.button>
        </a>
    </div>
</x-layouts.auth>
