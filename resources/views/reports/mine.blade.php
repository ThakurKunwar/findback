<x-layouts.app title="My reports" :noindex="true">

    {{-- EXACT same design as the Claims tab line --}}
    <div class="mb-6 flex border-b border-line" role="tablist">
        <div class="-mb-px border-b-2 border-forest pb-3 text-sm font-semibold text-ink">
            My reports <span class="ml-1 text-ink-mute">{{ $reports->total() }}</span>
        </div>
    </div>

    @if ($reports->isEmpty())
        <x-ui.empty icon="sparkles" title="Nothing posted yet" text="Lost or found something? Start here.">
            <div class="flex gap-3">
                <x-ui.button :href="route('reports.create', 'lost')">I lost something</x-ui.button>
                <x-ui.button variant="secondary" :href="route('reports.create', 'found')">I found something</x-ui.button>
            </div>
        </x-ui.empty>
    @else
        <div class="space-y-3">
            @foreach ($reports as $report)
                @php
                    $cover = $report->media->first();
                    $daysLeft =
                        $report->expires_at && $report->status->value === 'open'
                            ? max(0, (int) now()->diffInDays($report->expires_at, false))
                            : null;
                @endphp
                <div class="flex items-center gap-4 rounded-2xl border border-line bg-card p-3 sm:p-4">
                    <a href="{{ $report->url() }}"
                        class="block size-20 shrink-0 overflow-hidden rounded-xl bg-line-soft sm:size-24">
                        @if ($cover)
                            <img src="{{ $cover->url() }}" alt="" class="size-full object-cover">
                        @else
                            <span class="grid size-full place-items-center text-ink-mute/50"><x-icon name="photo"
                                    class="size-8" /></span>
                        @endif
                    </a>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-report.type-badge :report="$report" />
                            <x-report.status-badge :report="$report" />
                            @if ($report->active_claims_count > 0)
                                <x-ui.badge tone="amber">{{ $report->active_claims_count }}
                                    {{ \Illuminate\Support\Str::plural('claim', $report->active_claims_count) }}</x-ui.badge>
                            @endif
                        </div>
                        <a href="{{ $report->url() }}"
                            class="mt-1 block truncate font-semibold hover:underline">{{ $report->title }}</a>
                        <p class="truncate text-sm text-ink-soft">{{ $report->location->displayName() }}@if ($daysLeft !== null)
                                · {{ $daysLeft }} {{ \Illuminate\Support\Str::plural('day', $daysLeft) }} left
                            @endif
                        </p>
                    </div>
                    <x-ui.dropdown>
                        <x-slot:trigger>
                            <button type="button"
                                class="grid size-10 place-items-center rounded-xl text-ink-soft hover:bg-forest/5"
                                aria-label="Actions for {{ $report->title }}">
                                <x-icon name="menu" class="size-5" />
                            </button>
                        </x-slot:trigger>
                        <a href="{{ $report->url() }}" class="menu-item"><x-icon name="eye"
                                class="size-4.5 text-ink-mute" />Open</a>
                        @can('viewMatches', $report)
                            <a href="{{ route('reports.matches', $report) }}" class="menu-item"><x-icon name="sparkles"
                                    class="size-4.5 text-ink-mute" />Matches</a>
                        @endcan
                        @can('update', $report)
                            <a href="{{ route('reports.edit', $report) }}" class="menu-item"><x-icon name="pencil"
                                    class="size-4.5 text-ink-mute" />Edit</a>
                        @endcan
                        @can('renew', $report)
                            <form method="POST" action="{{ route('reports.renew', $report) }}">@csrf<button
                                    class="menu-item"><x-icon name="refresh" class="size-4.5 text-ink-mute" />Renew</button>
                            </form>
                        @endcan
                        @can('viewMatches', $report)
                            <a href="{{ route('reports.poster', $report) }}" target="_blank" class="menu-item"><x-icon
                                    name="printer" class="size-4.5 text-ink-mute" />Print poster</a>
                        @endcan
                    </x-ui.dropdown>
                </div>
            @endforeach
        </div>
        <div class="mt-8">{{ $reports->links('pagination.brand') }}</div>
    @endif
</x-layouts.app>
