@props(['title' => null, 'section' => ''])
@php
    $queue = collect(app(\App\Domain\Moderation\Queries\AttentionQueue::class)->items())->pluck('count', 'key');
    $nav = [
        ['admin.dashboard', 'Overview', 'home', 'dashboard', 0],
        [
            'admin.reports.index',
            'Reports',
            'doc-check',
            'reports',
            (int) ($queue['flags'] ?? 0) + (int) ($queue['risky_reports'] ?? 0),
        ],
        ['admin.matches.index', 'Matches', 'sparkles', 'matches', (int) ($queue['matches'] ?? 0)],
        [
            'admin.claims.index',
            'Claims',
            'shield-check',
            'claims',
            (int) ($queue['claims'] ?? 0) + (int) ($queue['stuck'] ?? 0),
        ],
        [
            'admin.support.index',
            'Support',
            'chat',
            'support',
            \App\Domain\Support\Models\SupportTicket::where('status', 'open')->count(),
        ],
        ['admin.users.index', 'People', 'user', 'users', 0],
        ['admin.activity.index', 'Activity', 'clock', 'activity', 0],
    ];
    if (auth()->user()->isAdmin()) {
        $nav[] = ['admin.settings.edit', 'Settings', 'filter', 'settings', 0];
    }
@endphp
<x-layouts.bare :title="($title ? $title . ' · ' : '') . 'Admin'" :noindex="true">
    <x-ui.flash />
    <div class="flex min-h-screen flex-1" x-data="{ menu: false }">
        {{-- Sidebar --}}
        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-60 -translate-x-full flex-col bg-forest text-paper transition lg:static lg:translate-x-0"
            x-bind:class="menu ? 'translate-x-0' : ''">
            <div class="flex h-16 items-center justify-between px-5"><x-brand.logo :light="true" /><span
                    class="rounded-md bg-sage px-1.5 py-0.5 text-[10px] font-bold uppercase text-forest">Admin</span>
            </div>
            <nav class="flex-1 space-y-1 px-3 py-4" aria-label="Admin">
                @foreach ($nav as [$route, $label, $icon, $key, $count])
                    <a href="{{ route($route) }}"
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ $section === $key ? 'bg-paper/12 text-paper' : 'text-paper/70 hover:bg-paper/8 hover:text-paper' }}">
                        <x-icon :name="$icon" class="size-5" />{{ $label }}
                        @if ($count > 0)
                            <span
                                class="ml-auto rounded-full bg-sage px-2 py-0.5 text-xs font-bold text-forest">{{ $count }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
            <div class="border-t border-paper/10 p-3">
                <a href="{{ route('home') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-paper/70 hover:bg-paper/8 hover:text-paper"><x-icon
                        name="arrow-left" class="size-5" />Back to site</a>
                <div class="mt-1 flex items-center gap-3 px-3 py-2"><x-ui.avatar :name="auth()->user()->name" size="sm" />
                    <div class="min-w-0 text-xs">
                        <p class="truncate font-semibold">{{ auth()->user()->name }}</p>
                        <p class="text-paper/50">{{ auth()->user()->role->label() }}</p>
                    </div>
                </div>
            </div>
        </aside>
        <div x-show="menu" x-cloak class="fixed inset-0 z-30 bg-forest/50 lg:hidden" x-on:click="menu = false"></div>

        {{-- Content --}}
        <div class="min-w-0 flex-1">
            <div class="flex h-14 items-center gap-3 border-b border-line px-4 lg:hidden">
                <button type="button" x-on:click="menu = true"
                    class="grid size-9 place-items-center rounded-lg hover:bg-forest/5" aria-label="Open menu"><x-icon
                        name="menu" /></button>
                <span class="font-semibold">Admin</span>
            </div>
            <main class="mx-auto w-full max-w-6xl animate-rise px-4 py-8 lg:px-8">{{ $slot }}</main>
        </div>
    </div>
</x-layouts.bare>
