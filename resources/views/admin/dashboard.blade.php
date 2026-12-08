<x-layouts.admin title="Overview" section="dashboard">
    <x-ui.page-header title="Overview" />

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ($stats as [$label, $value])
            <x-ui.card pad="p-5"><p class="text-3xl font-bold tabular-nums">{{ is_numeric($value) ? number_format($value) : $value }}</p><p class="mt-0.5 text-sm text-ink-soft">{{ $label }}</p></x-ui.card>
        @endforeach
    </div>

    <section class="mt-10">
        <h2 class="text-lg font-semibold">Needs attention</h2>
        @php($open = $attention->filter(fn ($i) => $i['count'] > 0))
        @if ($open->isEmpty())
            <div class="mt-3 flex items-center gap-3 rounded-2xl border border-sage bg-sage-soft p-5 text-sage-deep"><x-icon name="check-circle" class="size-6" /><p class="font-semibold">All clear. Nothing needs a human right now.</p></div>
        @else
            <div class="mt-3 space-y-3">
                @foreach ($open as $item)
                    <a href="{{ $item['url'] }}" class="flex items-center gap-4 rounded-2xl border border-line border-l-4 bg-card p-4 transition hover:border-forest/40 {{ $item['tone'] === 'danger' ? 'border-l-danger' : 'border-l-amber-deep' }}">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl text-lg font-bold {{ $item['tone'] === 'danger' ? 'bg-danger-soft text-danger-deep' : 'bg-amber-soft text-amber-deep' }}">{{ $item['count'] }}</span>
                        <div class="min-w-0 flex-1"><p class="font-semibold">{{ $item['label'] }}</p><p class="text-sm text-ink-soft">{{ $item['hint'] }}</p></div>
                        <span class="hidden items-center gap-1 text-sm font-semibold sm:inline-flex">Review<x-icon name="arrow-right" class="size-4" /></span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-10">
        <div class="flex items-end justify-between"><h2 class="text-lg font-semibold">Recent activity</h2><a href="{{ route('admin.activity.index') }}" class="text-sm font-semibold hover:underline">See all</a></div>
        <x-ui.card pad="p-0" class="mt-3 divide-y divide-line">
            @forelse ($logs as $log)
                <div class="flex items-center gap-3 px-4 py-3 text-sm"><x-ui.avatar :name="$actors[$log->actor_id] ?? 'System'" size="sm" /><p class="min-w-0 flex-1 truncate"><span class="font-semibold">{{ $actors[$log->actor_id] ?? 'System' }}</span> <x-admin.action :action="$log->action" /></p><span class="shrink-0 text-xs text-ink-mute">{{ $log->created_at?->diffForHumans() }}</span></div>
            @empty
                <p class="px-4 py-6 text-center text-sm text-ink-mute">No activity yet.</p>
            @endforelse
        </x-ui.card>
    </section>
</x-layouts.admin>
