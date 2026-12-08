<x-layouts.admin title="Activity" section="activity">
    <x-ui.page-header title="Activity" subtitle="Every important action, newest first." />

    <form method="GET" class="mb-5 flex gap-3"><input type="search" name="q" value="{{ $search }}" placeholder="Filter, e.g. claim or suspended" class="input w-72"><x-ui.button variant="secondary">Filter</x-ui.button></form>

    <x-ui.card pad="p-0" class="overflow-x-auto">
        <table class="w-full min-w-[40rem]">
            <thead class="border-b border-line"><tr><th class="th">When</th><th class="th">Who</th><th class="th">What</th><th class="th">Details</th></tr></thead>
            <tbody class="divide-y divide-line">
                @forelse ($logs as $log)
                    <tr>
                        <td class="td whitespace-nowrap text-ink-soft">{{ $log->created_at?->format('M j, g:i A') }}</td>
                        <td class="td font-medium">{{ $actors[$log->actor_id] ?? 'System' }}</td>
                        <td class="td"><x-admin.action :action="$log->action" /></td>
                        <td class="td text-xs text-ink-soft">@foreach ($log->meta ?? [] as $key => $value){{ str_replace('_', ' ', $key) }}: <span class="font-medium text-ink">{{ is_bool($value) ? ($value ? 'yes' : 'no') : $value }}</span>@if (! $loop->last) · @endif @endforeach</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-10 text-center text-sm text-ink-mute">Nothing yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.card>
    <div class="mt-6">{{ $logs->links('pagination.brand') }}</div>
</x-layouts.admin>
