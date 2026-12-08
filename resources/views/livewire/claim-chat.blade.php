<section wire:poll.5s.visible class="overflow-hidden rounded-2xl border border-line bg-card" x-data="{ wasAtBottom: true, distanceToBottom: 0 }">
    <header class="flex items-center gap-3 border-b border-line px-5 py-3.5">
        <x-icon name="chat" class="size-5 text-ink-soft" />
        <h2 class="font-semibold">Chat</h2>
        <span class="ml-auto text-xs text-ink-mute">
            {{ $readonly ? 'Conversation closed' : 'Only you two can read this' }}
        </span>
    </header>

    <div x-ref="feed" @scroll.passive="wasAtBottom = ($el.scrollHeight - $el.scrollTop - $el.clientHeight) < 40"
        x-init="const feed = $el;
        $nextTick(() => { feed.scrollTop = feed.scrollHeight });

        $watch('$wire.messageCount', (newCount, oldCount) => {
            if (newCount > oldCount && wasAtBottom) {
                $nextTick(() => { feed.scrollTop = feed.scrollHeight });
            }
        });

        $watch('$wire.loadedCount', (newCount, oldCount) => {
            if (newCount > oldCount && distanceToBottom > 0) {
                $nextTick(() => {
                    feed.scrollTop = feed.scrollHeight - distanceToBottom;
                    distanceToBottom = 0;
                });
            }
        });" class="max-h-96 min-h-44 space-y-3 overflow-y-auto bg-paper p-4">
        @if ($hasMore)
            <div class="pb-2 text-center">
                <button type="button" wire:click="loadEarlier"
                    x-on:click="distanceToBottom = $refs.feed.scrollHeight - $refs.feed.scrollTop"
                    wire:loading.attr="disabled" wire:target="loadEarlier"
                    class="text-xs font-medium text-ink-mute hover:text-ink">
                    <span wire:loading.remove wire:target="loadEarlier">Load earlier messages</span>
                    <span wire:loading wire:target="loadEarlier">Loading…</span>
                </button>
            </div>
        @endif

        @forelse ($messages as $message)
            @php($mine = $message->sender_id === $me)
            <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}" wire:key="msg-{{ $message->id }}">
                <div class="max-w-[82%]">
                    <div
                        class="rounded-2xl px-4 py-2.5 text-sm {{ $mine ? 'rounded-br-md bg-forest text-paper' : 'rounded-bl-md border border-line bg-card' }}">
                        <p class="whitespace-pre-line break-words">{{ $message->body }}</p>
                    </div>
                    <p class="mt-1 px-1 text-[11px] text-ink-mute {{ $mine ? 'text-right' : '' }}">
                        {{ $mine ? 'You' : \Illuminate\Support\Str::before($message->sender->name, ' ') }} ·
                        {{ $message->created_at->format('M j, g:i A') }}
                    </p>
                </div>
            </div>
        @empty
            <div class="grid h-36 place-items-center text-center text-sm text-ink-mute">Say hello and agree where to
                meet.</div>
        @endforelse
    </div>

    @if ($readonly)
        <div class="border-t border-line bg-paper px-5 py-4 text-center">
            <p class="text-sm font-medium text-ink-soft">This conversation is closed.</p>
            <p class="mt-0.5 text-xs text-ink-mute">You can still read the messages, but new ones can't be sent.</p>
        </div>
    @else
        <form wire:submit="send" class="border-t border-line p-3">
            <div class="flex gap-2">
                <input type="text" wire:model="body" maxlength="1000" placeholder="Write a message"
                    autocomplete="off" class="input">
                <x-ui.button>Send</x-ui.button>
            </div>
            @error('body')
                <p class="error-text">{{ $message }}</p>
            @enderror
            <p class="mt-2 text-[11px] text-ink-mute">Never send your handover code here.</p>
        </form>
    @endif
</section>
