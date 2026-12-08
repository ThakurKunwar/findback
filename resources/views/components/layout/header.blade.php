@php
    $user = auth()->user();
    $unread = $user ? $user->unreadNotifications()->count() : 0;
    $link = fn(bool $active): string => 'rounded-lg px-3 py-2 text-sm font-medium transition ' .
        ($active ? 'bg-forest/8 text-ink' : 'text-ink-soft hover:bg-forest/5 hover:text-ink');
@endphp
<header class="sticky top-0 z-40 border-b border-line bg-paper/90 backdrop-blur-lg">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4">
        <div class="flex items-center gap-8">
            <a href="{{ route('home') }}" aria-label="{{ config('app.name') }} home"><x-brand.logo /></a>
            <nav class="hidden items-center gap-1 md:flex" aria-label="Main">
                <a href="{{ route('reports.index') }}"
                    class="{{ $link(request()->routeIs('reports.index', 'reports.show')) }}">Browse</a>
                @auth
                    <a href="{{ route('reports.mine') }}" class="{{ $link(request()->routeIs('reports.mine')) }}">My
                        reports</a>
                    <a href="{{ route('claims.index') }}" class="{{ $link(request()->routeIs('claims.*')) }}">Claims</a>
                @endauth
            </nav>
        </div>

        <div class="flex items-center gap-1.5">
            @auth
                <x-ui.dropdown class="hidden md:block" width="w-60">
                    <x-slot:trigger><x-ui.button type="button" size="sm"
                            icon="plus">Report</x-ui.button></x-slot:trigger>
                    <a href="{{ route('reports.create', 'lost') }}" class="menu-item"><x-icon name="search"
                            class="size-4.5 text-ink-mute" />I lost something</a>
                    <a href="{{ route('reports.create', 'found') }}" class="menu-item"><x-icon name="sparkles"
                            class="size-4.5 text-ink-mute" />I found something</a>
                </x-ui.dropdown>

                <a href="{{ route('notifications.index') }}"
                    class="relative grid size-10 place-items-center rounded-xl text-ink-soft hover:bg-forest/5 hover:text-ink"
                    aria-label="Notifications{{ $unread ? ', ' . $unread . ' unread' : '' }}">
                    <x-icon name="bell" class="size-5.5" />
                    @if ($unread > 0)
                        <span
                            class="absolute right-1.5 top-1.5 grid min-w-4.5 place-items-center rounded-full bg-clay px-1 text-[10px] font-bold leading-4.5 text-paper ring-2 ring-paper">{{ $unread > 9 ? '9+' : $unread }}</span>
                    @endif
                </a>

                <x-ui.dropdown class="hidden md:block" width="w-60">
                    <x-slot:trigger><button type="button"
                            class="flex items-center gap-1 rounded-xl p-1 hover:bg-forest/5"
                            aria-label="Account menu"><x-ui.avatar :name="$user->name" /><x-icon name="chevron-down"
                                class="size-4 text-ink-mute" /></button></x-slot:trigger>
                    <div class="px-3 py-2">
                        <p class="truncate text-sm font-semibold">{{ $user->name }}</p>
                        <p class="truncate text-xs text-ink-mute">{{ $user->email }}</p>
                    </div>
                    <div class="my-1 h-px bg-line"></div>
                    <a href="{{ route('profile.edit') }}" class="menu-item"><x-icon name="user"
                            class="size-4.5 text-ink-mute" />Profile</a>
                    @can('access-admin')
                        <a href="{{ route('admin.dashboard') }}" class="menu-item"><x-icon name="shield-check"
                                class="size-4.5 text-ink-mute" />Admin panel</a>
                    @endcan
                    <a href="{{ route('help') }}" class="menu-item"><x-icon name="question-mark-circle"
                            class="size-4.5 text-ink-mute" />Help & Support</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="menu-item"><x-icon
                                name="logout" class="size-4.5 text-ink-mute" />Sign out</button></form>
                </x-ui.dropdown>
            @else
                <a href="{{ route('login') }}"
                    class="hidden rounded-lg px-3 py-2 text-sm font-medium text-ink-soft hover:text-ink sm:inline-flex">Sign
                    in</a>
                <x-ui.button :href="route('register')" size="sm">Get started</x-ui.button>
            @endauth
        </div>
    </div>
</header>
