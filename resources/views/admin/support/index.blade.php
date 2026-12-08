<x-layouts.admin title="Support Inbox" section="support">
    <x-ui.page-header title="Support Inbox" />

    <div class="space-y-4">
        @forelse ($tickets as $ticket)
            <x-ui.card class="p-5" x-data="{ open: false }">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <x-ui.badge :tone="$ticket->status === 'open' ? 'amber' : 'sage'" :dot="true">{{ ucfirst($ticket->status) }}</x-ui.badge>
                            <span class="text-xs text-ink-mute">{{ $ticket->created_at->diffForHumans() }}</span>
                            @if (!$ticket->user_id)
                                <x-ui.badge tone="danger">Guest</x-ui.badge>
                            @endif
                        </div>
                        <p class="mt-2 font-semibold">{{ $ticket->name }} <span
                                class="font-normal text-ink-soft">({{ $ticket->email }})</span></p>
                        <p class="mt-1 text-sm text-ink-soft line-clamp-1">{{ $ticket->message }}</p>
                    </div>
                    <x-ui.button variant="secondary" size="sm" @click="open = !open"
                        x-text="open ? 'Close' : 'Manage'"></x-ui.button>
                </div>

                <div x-show="open" x-cloak x-transition class="mt-5 border-t border-line pt-5">
                    <p class="text-sm text-ink-soft whitespace-pre-line bg-paper p-4 rounded-xl mb-4">
                        {{ $ticket->message }}</p>

                    <form method="POST" action="{{ route('admin.support.update', $ticket) }}" class="space-y-4">
                        @csrf @method('PUT')
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-ui.select name="status" label="Status">
                                <option value="open" @selected($ticket->status === 'open')>Open</option>
                                <option value="resolved" @selected($ticket->status === 'resolved')>Resolved</option>
                            </x-ui.select>
                            <x-ui.input name="admin_note" label="Internal Note" :value="$ticket->admin_note"
                                placeholder="Action taken..." />
                        </div>
                        <div class="flex justify-end"><x-ui.button size="sm">Save Ticket</x-ui.button></div>
                    </form>
                </div>
            </x-ui.card>
        @empty
            <x-ui.empty icon="check-circle" title="Inbox Zero" text="No support tickets." />
        @endforelse
    </div>
    <div class="mt-6">{{ $tickets->links('pagination.brand') }}</div>
</x-layouts.admin>
