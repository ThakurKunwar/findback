<x-layouts.app title="Matches" :noindex="true">
    {{-- Dynamic Title based on who is viewing --}}
    <x-ui.page-header :title="$isLost ? 'Possible Owners' : 'Possible Items You Found'" :subtitle="'For “' . $report->title . '”'" :back="$report->url()" backLabel="Back to report" />

    @if ($matches->isEmpty())
        <x-ui.empty icon="sparkles" title="No matches yet" text="We'll tell you as soon as something fits." />
    @else
        <div class="space-y-4">
            @foreach ($matches as $match)
                @php
                    // THE SMART FIX: If I'm the loser, show the found item. If I'm the finder, show the lost item.
                    $otherReport = $isLost ? $match->found : $match->lost;
                    $cover = $otherReport->media->first();
                    $band = $match->band($highFrom);
                @endphp
                <x-ui.card pad="p-4 sm:p-5" x-data="{ no: false }">
                    <div class="flex flex-col gap-5 sm:flex-row">
                        <a href="{{ $otherReport->url() }}"
                            class="block aspect-[4/3] w-full shrink-0 overflow-hidden rounded-xl bg-line-soft sm:w-48">
                            @if ($cover)
                                <img src="{{ $cover->url() }}" alt="" class="size-full object-cover">
                            @else
                                <span class="grid size-full place-items-center text-ink-mute/50"><x-icon name="photo"
                                        class="size-10" /></span>
                            @endif
                        </a>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <x-ui.badge :tone="$band->tone()" :dot="true">{{ $band->label() }}</x-ui.badge>
                                <span
                                    class="text-sm font-semibold tabular-nums text-ink-soft">{{ $match->score }}%</span>
                            </div>

                            <a href="{{ $otherReport->url() }}"
                                class="mt-2 block text-lg font-semibold hover:underline">{{ $otherReport->title }}</a>
                            <p class="text-sm text-ink-soft">
                                {{ $otherReport->location->displayName() }} ·
                                {{ $isLost ? 'found' : 'lost' }} {{ $otherReport->occurred_on->format('M j') }}
                            </p>

                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @foreach ($match->reasons as $reason)
                                    <span
                                        class="rounded-full bg-sage-soft px-2.5 py-1 text-xs font-medium text-sage-deep">{{ $reason }}</span>
                                @endforeach
                                @foreach ($match->conflicts ?? [] as $conflict)
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full bg-clay-soft px-2.5 py-1 text-xs font-medium text-clay-deep">
                                        <x-icon name="warning" class="size-3.5" />{{ $conflict }}
                                    </span>
                                @endforeach
                            </div>

                            <div class="mt-5 flex flex-wrap gap-2">
                                <x-ui.button :href="$otherReport->url()">View {{ $isLost ? 'found' : 'lost' }} item</x-ui.button>
                                <x-ui.button type="button" variant="ghost" x-on:click="no = !no">
                                    {{ $isLost ? 'Not mine' : 'Not a match' }}
                                </x-ui.button>
                            </div>

                            <form x-cloak x-show="no" x-transition method="POST"
                                action="{{ route('matches.dismiss', $match) }}"
                                class="mt-4 space-y-3 rounded-xl border border-line bg-paper p-4">
                                @csrf
                                <p class="text-sm font-semibold">Why isn't this a match?</p>
                                <div class="space-y-2">
                                    @foreach (\App\Domain\Matching\Enums\DismissReason::cases() as $reason)
                                        <label class="flex cursor-pointer items-center gap-2.5 text-sm">
                                            <input type="radio" name="reason" value="{{ $reason->value }}" required
                                                class="size-4 border-line text-forest focus:ring-sage">
                                            {{ $reason->label() }}
                                        </label>
                                    @endforeach
                                </div>
                                <x-ui.button size="sm">Hide this match</x-ui.button>
                            </form>
                        </div>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</x-layouts.app>
