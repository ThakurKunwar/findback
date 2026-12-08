<x-layouts.admin title="Matches" section="matches">
    <x-ui.page-header title="Matches" subtitle="Check strong matches that were rejected. Your verdicts show where the scoring is wrong." />

    <div class="mb-6 flex gap-6 border-b border-line">
        @foreach (['review' => 'Needs review', 'strong' => 'Strong', 'all' => 'All'] as $key => $label)
            <a href="{{ route('admin.matches.index', ['tab' => $key]) }}" class="-mb-px border-b-2 pb-3 text-sm font-semibold {{ $tab === $key ? 'border-forest text-ink' : 'border-transparent text-ink-mute hover:text-ink' }}">{{ $label }} <span class="ml-1 text-ink-mute">{{ $counts[$key] }}</span></a>
        @endforeach
    </div>

    @if ($matches->isEmpty())
        <x-ui.empty icon="check-circle" title="Nothing here" text="No matches in this view." />
    @else
        <div class="space-y-4">
            @foreach ($matches as $match)
                @php($band = $match->band($high))
                <x-ui.card pad="p-5" class="{{ $match->needs_review ? 'border-l-4 border-l-danger' : '' }}">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge :tone="$band->tone()" :dot="true">{{ $band->label() }} · {{ $match->score }}%</x-ui.badge>
                        <x-ui.badge :tone="$match->status->value === 'dismissed' ? 'ink' : 'outline'">{{ $match->status->value === 'dismissed' ? 'Dismissed' : 'Shown to owner' }}</x-ui.badge>
                        @if ($match->dismiss_reason)<span class="text-sm text-ink-soft">Reason: <strong class="font-semibold text-ink">{{ $match->dismiss_reason->label() }}</strong></span>@endif
                        @if ($match->review_outcome)<x-ui.badge tone="sage">{{ $match->review_outcome->label() }}</x-ui.badge>@endif
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="rounded-xl bg-paper p-3"><p class="text-xs font-semibold uppercase tracking-wide text-clay-deep">Lost</p><a href="{{ $match->lost->url() }}" class="mt-0.5 block font-semibold hover:underline">{{ $match->lost->title }}</a><p class="text-xs text-ink-mute">{{ $match->lost->owner->name }}</p></div>
                        <div class="rounded-xl bg-paper p-3"><p class="text-xs font-semibold uppercase tracking-wide text-sage-deep">Found</p><a href="{{ $match->found->url() }}" class="mt-0.5 block font-semibold hover:underline">{{ $match->found->title }}</a><p class="text-xs text-ink-mute">{{ $match->found->owner->name }}</p></div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach ($match->reasons as $reason)<span class="rounded-full bg-sage-soft px-2.5 py-1 text-xs font-medium text-sage-deep">{{ $reason }}</span>@endforeach
                        @foreach ($match->conflicts ?? [] as $conflict)<span class="rounded-full bg-clay-soft px-2.5 py-1 text-xs font-medium text-clay-deep">{{ $conflict }}</span>@endforeach
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($match->needs_review)
                            <form method="POST" action="{{ route('admin.matches.review', $match) }}">@csrf<input type="hidden" name="outcome" value="scorer_wrong"><x-ui.button size="sm" variant="secondary">The score was wrong</x-ui.button></form>
                            <form method="POST" action="{{ route('admin.matches.review', $match) }}">@csrf<input type="hidden" name="outcome" value="scorer_correct"><x-ui.button size="sm" variant="secondary">The score was right</x-ui.button></form>
                        @endif
                        @if ($match->status->value === 'dismissed')
                            <form method="POST" action="{{ route('admin.matches.reopen', $match) }}">@csrf<x-ui.button size="sm" variant="ghost">Show to owner again</x-ui.button></form>
                        @endif
                    </div>
                </x-ui.card>
            @endforeach
        </div>
        <div class="mt-6">{{ $matches->links('pagination.brand') }}</div>
    @endif
</x-layouts.admin>
