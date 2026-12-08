<x-layouts.app title="Profile" :noindex="true">
    <x-ui.page-header title="Profile" />

    <div class="mx-auto max-w-2xl space-y-6">

        {{-- Header Card --}}
        <x-ui.card>
            <div class="flex items-center gap-4">
                <x-ui.avatar :name="$user->name" size="lg" />
                <div class="min-w-0">
                    <p class="truncate font-semibold">{{ $user->name }}</p>
                    <p class="truncate text-sm text-ink-soft">{{ $user->email }}</p>
                </div>
                <div class="ml-auto">
                    @if ($user->hasVerifiedEmail())
                        <x-ui.badge tone="sage" :dot="true">Verified</x-ui.badge>
                    @else
                        <x-ui.badge tone="amber" :dot="true">Not verified</x-ui.badge>
                    @endif
                </div>
            </div>
        </x-ui.card>

        {{-- Details Form --}}
        <x-ui.card>
            <h2 class="text-lg font-semibold">Details</h2>

            @php
                $cooldownDays = config('findback.identity.email_cooldown_days');
                $canChangeEmail =
                    $user->email_changed_at === null || $user->email_changed_at->diffInDays(now()) >= $cooldownDays;
                $daysLeft = $user->email_changed_at
                    ? max(0, $cooldownDays - (int) $user->email_changed_at->diffInDays(now()))
                    : 0;
            @endphp

            <form method="POST" action="{{ route('profile.update') }}" class="mt-5 grid gap-5 sm:grid-cols-2">
                @csrf
                @method('PUT')

                <x-ui.input name="name" label="Full name" :value="old('name', $user->name)" required />
                <x-ui.input name="phone" type="tel" label="Phone" :optional="true" :value="old('phone', $user->phone)" />

                <div class="sm:col-span-2">
                    <x-ui.input name="email" type="email" label="Email" :value="old('email', $user->email)" required
                        :disabled="!$canChangeEmail" :hint="$canChangeEmail
                            ? 'Changing it means verifying again.'
                            : 'Locked for ' . $daysLeft . ' days due to a recent change.'"
                        class="{{ !$canChangeEmail ? 'bg-line-soft cursor-not-allowed opacity-70 text-ink-mute' : '' }}" />
                </div>

                <div class="sm:col-span-2">
                    <x-ui.button>Save</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        {{-- Password Form --}}
        <x-ui.card>
            <h2 class="text-lg font-semibold">Password</h2>
            <form method="POST" action="{{ route('profile.password') }}" class="mt-5 space-y-5">
                @csrf
                @method('PUT')
                <x-ui.password name="current_password" label="Current password" required
                    autocomplete="current-password" />
                <x-ui.password name="password" label="New password" :meter="true" required
                    autocomplete="new-password" />
                <x-ui.password name="password_confirmation" label="Confirm new password" required
                    autocomplete="new-password" />
                <x-ui.button>Update password</x-ui.button>
            </form>
        </x-ui.card>

    </div>
</x-layouts.app>
