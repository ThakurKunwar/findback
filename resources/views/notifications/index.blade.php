<x-layouts.app title="Notifications" :noindex="true">
    <x-ui.page-header title="Notifications" />

    @if ($notifications->isEmpty())
        <x-ui.empty icon="bell" title="Nothing new" text="Matches, claims and handovers show up here." />
    @else
        <div class="space-y-2">
            @foreach ($notifications as $notification)
                @php
                    $isNew = in_array($notification->id, $unreadIds, true);
                    $icon = match (class_basename($notification->type)) {
                        'PotentialMatchFound' => 'sparkles',
                        'PotentialMatchFoundForFinder' => 'search',
                        'ClaimReceived' => 'chat',
                        'ClaimDecisionMade' => 'shield-check',
                        'HandoverCompletedNotice' => 'check-circle',
                        'NewChatMessage' => 'chat',
                        default => 'bell',
                    };
                @endphp
                <a href="{{ $notification->data['url'] ?? '#' }}"
                    class="flex items-start gap-4 rounded-2xl border p-4 transition hover:border-forest/40 {{ $isNew ? 'border-sage bg-sage-soft' : 'border-line bg-card' }}">
                    <span
                        class="grid size-10 shrink-0 place-items-center rounded-xl {{ $isNew ? 'bg-sage text-forest' : 'bg-line-soft text-ink-soft' }}"><x-icon
                            :name="$icon" class="size-5" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">{{ $notification->data['title'] ?? 'Notification' }}</p>
                        <p class="text-sm text-ink-soft">{{ $notification->data['body'] ?? '' }}</p>
                        <p class="mt-1 text-xs text-ink-mute">{{ $notification->created_at->diffForHumans() }}</p>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="mt-8">{{ $notifications->links('pagination.brand') }}</div>
    @endif
</x-layouts.app>
