@php
    $defaultTab =
        $onMyFinds->filter(fn($c) => $c->status->value === 'pending')->isNotEmpty() || $mine->isEmpty()
            ? 'finds'
            : 'mine';
@endphp

<x-layouts.app title="Claims" :noindex="true">
    <div x-data="{ tab: '{{ $defaultTab }}' }">

        {{-- Clean Tab Bar with bottom border --}}
        <div class="mb-6 flex gap-6 border-b border-line" role="tablist">
            <button type="button" role="tab" x-on:click="tab = 'finds'" x-bind:aria-selected="tab === 'finds'"
                x-bind:class="tab === 'finds' ? 'border-forest text-ink' : 'border-transparent text-ink-mute hover:text-ink'"
                class="-mb-px border-b-2 pb-3 text-sm font-semibold">
                On my finds <span class="ml-1 text-ink-mute">{{ $onMyFinds->count() }}</span>
            </button>
            <button type="button" role="tab" x-on:click="tab = 'mine'" x-bind:aria-selected="tab === 'mine'"
                x-bind:class="tab === 'mine' ? 'border-forest text-ink' : 'border-transparent text-ink-mute hover:text-ink'"
                class="-mb-px border-b-2 pb-3 text-sm font-semibold">
                My claims <span class="ml-1 text-ink-mute">{{ $mine->count() }}</span>
            </button>
        </div>

        <section x-show="tab === 'finds'" role="tabpanel" class="space-y-3">
            @forelse ($onMyFinds as $claim)
                <a href="{{ route('claims.show', $claim) }}"
                    class="flex items-center gap-4 rounded-2xl border border-line bg-card p-4 transition hover:border-forest/40">
                    <x-ui.avatar :name="$claim->claimant->name" size="lg" />
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge :tone="$claim->status->tone()" :dot="true">{{ $claim->status->label() }}</x-ui.badge>
                            @if ($claim->status->isActive() && $claim->risk_level->value !== 'low')
                                <x-ui.badge :tone="$claim->risk_level->tone()">{{ $claim->risk_level->label() }}</x-ui.badge>
                            @endif
                        </div>
                        <p class="mt-1 truncate font-semibold">
                            {{ \Illuminate\Support\Str::before($claim->claimant->name, ' ') }} ·
                            {{ $claim->report->title }}
                        </p>
                        <p class="text-sm text-ink-soft">{{ $claim->created_at->diffForHumans() }}</p>
                    </div>
                    <x-icon name="arrow-right" class="size-5 text-ink-mute" />
                </a>
            @empty
                <x-ui.empty icon="doc-check" title="No claims yet"
                    text="When someone claims an item you found, it shows here." />
            @endforelse
        </section>

        <section x-show="tab === 'mine'" x-cloak role="tabpanel" class="space-y-3">
            @forelse ($mine as $claim)
                @php($cover = $claim->report->media->first())
                <a href="{{ route('claims.show', $claim) }}"
                    class="flex items-center gap-4 rounded-2xl border border-line bg-card p-4 transition hover:border-forest/40">
                    <span class="block size-14 shrink-0 overflow-hidden rounded-xl bg-line-soft">
                        @if ($cover)
                            <img src="{{ $cover->url() }}" alt="" class="size-full object-cover">
                        @else
                            <span class="grid size-full place-items-center text-ink-mute/50"><x-icon name="photo"
                                    class="size-6" /></span>
                        @endif
                    </span>
                    <div class="min-w-0 flex-1">
                        <x-ui.badge :tone="$claim->status->tone()" :dot="true">{{ $claim->status->label() }}</x-ui.badge>
                        <p class="mt-1 truncate font-semibold">{{ $claim->report->title }}</p>
                        <p class="text-sm text-ink-soft">{{ $claim->created_at->diffForHumans() }}</p>
                    </div>
                    <x-icon name="arrow-right" class="size-5 text-ink-mute" />
                </a>
            @empty
                <x-ui.empty icon="search" title="No claims yet" text="Found your item? Open it and claim it.">
                    <x-ui.button :href="route('reports.index', ['type' => 'found'])">Browse found items</x-ui.button>
                </x-ui.empty>
            @endforelse
        </section>
    </div>
</x-layouts.app>
