<x-layouts.admin title="Reports" section="reports">
    <x-ui.page-header title="Reports" />

    <form method="GET" class="mb-5 flex flex-wrap items-center gap-3">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search title" class="input w-56">
        <select name="status" class="select w-auto" onchange="this.form.submit()">
            <option value="">Any status</option>
            @foreach (\App\Domain\Reports\Enums\ReportStatus::cases() as $s)
                <option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>
            @endforeach
        </select>
        <select name="type" class="select w-auto" onchange="this.form.submit()">
            <option value="">Lost &amp; found</option>
            @foreach (\App\Domain\Reports\Enums\ReportType::cases() as $t)
                <option value="{{ $t->value }}" @selected($type === $t)>{{ $t->label() }}</option>
            @endforeach
        </select>
        <div class="inline-flex rounded-xl border border-line bg-card p-1 text-sm font-semibold">
            @foreach (['' => 'All', 'flagged' => 'Reported', 'review' => 'Warnings'] as $value => $label)
                <a href="{{ request()->fullUrlWithQuery(['filter' => $value ?: null, 'page' => null]) }}"
                    class="rounded-lg px-3 py-1.5 {{ $filter === $value ? 'bg-forest text-paper' : 'text-ink-soft hover:text-ink' }}">{{ $label }}</a>
            @endforeach
        </div>

        <x-ui.button variant="secondary">Search</x-ui.button>

        @if (request()->anyFilled(['q', 'status', 'type', 'filter']))
            <a href="{{ route('admin.reports.index') }}" class="text-sm font-semibold text-danger-deep hover:underline">
                Clear filters
            </a>
        @endif

    </form>

    <x-ui.card pad="p-0" class="overflow-x-auto">
        <table class="w-full min-w-[44rem]">
            <thead class="border-b border-line">
                <tr>
                    <th class="th">Report</th>
                    <th class="th">Status</th>
                    <th class="th">Signals</th>
                    <th class="th">Posted</th>
                    <th class="th"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($reports as $report)
                    <tr>
                        <td class="td">
                            <div class="flex items-center gap-2"><x-report.type-badge :report="$report" /><a
                                    href="{{ $report->url() }}"
                                    class="font-semibold hover:underline">{{ $report->title }}</a></div>
                            <p class="mt-0.5 text-xs text-ink-mute">{{ $report->owner->name }} ·
                                {{ $report->location->displayName() }}</p>
                        </td>
                        <td class="td"><x-report.status-badge :report="$report" /></td>
                        <td class="td">
                            <div class="flex flex-wrap gap-1.5">
                                @if ($report->open_flags_count > 0)
                                    <x-ui.badge tone="danger">{{ $report->open_flags_count }}
                                        {{ \Illuminate\Support\Str::plural('flag', $report->open_flags_count) }}</x-ui.badge>
                                @endif
                                @foreach ($report->risk_flags ?? [] as $flag)
                                    <x-ui.badge tone="amber">{{ str_replace('_', ' ', $flag) }}</x-ui.badge>
                                @endforeach
                                @if ($report->open_flags_count === 0 && !$report->needs_review)
                                    <span class="text-xs text-ink-mute">None</span>
                                @endif
                            </div>
                        </td>
                        <td class="td text-ink-soft">{{ $report->created_at->format('M j, Y') }}</td>
                        <td class="td text-right">
                            <x-ui.dropdown>
                                <x-slot:trigger><button type="button"
                                        class="grid size-9 place-items-center rounded-lg hover:bg-forest/5"
                                        aria-label="Actions"><x-icon name="menu" class="size-5" /></button></x-slot:trigger>
                                <a href="{{ $report->url() }}" class="menu-item"><x-icon name="eye"
                                        class="size-4.5 text-ink-mute" />View</a>
                                @if ($report->open_flags_count > 0)
                                    <form method="POST" action="{{ route('admin.reports.dismiss', $report) }}">
                                        @csrf<button class="menu-item"><x-icon name="check"
                                                class="size-4.5 text-ink-mute" />Dismiss flags</button></form>
                                @endif
                                @if ($report->needs_review)
                                    <form method="POST" action="{{ route('admin.reports.clear', $report) }}">
                                        @csrf<button class="menu-item"><x-icon name="check"
                                                class="size-4.5 text-ink-mute" />Mark as checked</button></form>
                                @endif
                                @if ($report->status->canTransitionTo(\App\Domain\Reports\Enums\ReportStatus::Rejected))
                                    <x-ui.confirm-form action="{{ route('admin.reports.hide', $report) }}"
                                        method="POST" title="Take down this report?"
                                        description="This will hide the report from the public and mark it as rejected. The user will lose visibility."
                                        confirmText="Yes, take it down" variant="danger">
                                        {{-- This is the button that triggers the modal --}}
                                        <button class="menu-item text-danger-deep w-full text-left">
                                            <x-icon name="x" class="size-4.5" />Take down
                                        </button>
                                    </x-ui.confirm-form>
                                @endif
                                @if ($report->status->value === 'rejected')
                                    <x-ui.confirm-form action="{{ route('admin.reports.restore', $report) }}"
                                        method="POST" title="Restore this report?"
                                        description="The report will become publicly visible again. Make sure it complies with your guidelines."
                                        confirmText="Yes, restore it" variant="primary">
                                        <button class="menu-item w-full text-left">
                                            <x-icon name="refresh" class="size-4.5 text-ink-mute" />Restore
                                        </button>
                                    </x-ui.confirm-form>
                                @endif
                            </x-ui.dropdown>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-sm text-ink-mute">No reports match.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.card>
    <div class="mt-6">{{ $reports->links('pagination.brand') }}</div>
</x-layouts.admin>
