<x-layouts.admin title="People" section="users">
    <x-ui.page-header title="People" />

    <form method="GET" class="mb-5 flex flex-wrap items-center gap-3">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search name or email" class="input w-64">
        <select name="role" class="select w-auto" onchange="this.form.submit()"><option value="">Any role</option>@foreach (\App\Domain\Identity\Enums\UserRole::cases() as $r)<option value="{{ $r->value }}" @selected($role === $r)>{{ $r->label() }}</option>@endforeach</select>
        <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="state" value="suspended" @checked($onlySuspended) onchange="this.form.submit()" class="size-4 rounded border-line text-forest focus:ring-sage">Suspended only</label>
        <x-ui.button variant="secondary">Search</x-ui.button>
    </form>

    <x-ui.card pad="p-0" class="overflow-x-auto">
        <table class="w-full min-w-[46rem]">
            <thead class="border-b border-line"><tr><th class="th">Person</th><th class="th">Role</th><th class="th">Activity</th><th class="th">Joined</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-line">
                @foreach ($users as $person)
                    <tr class="{{ $person->isSuspended() ? 'bg-danger-soft/40' : '' }}">
                        <td class="td"><div class="flex items-center gap-3"><x-ui.avatar :name="$person->name" /><div class="min-w-0"><p class="truncate font-semibold">{{ $person->name }} @if ($person->isSuspended())<x-ui.badge tone="danger">Suspended</x-ui.badge>@endif</p><p class="truncate text-xs text-ink-mute">{{ $person->email }}</p>@if ($person->isSuspended())<p class="text-xs text-danger-deep">{{ $person->suspension_reason }}</p>@endif</div></div></td>
                        <td class="td">
                            @can('manage-settings')
                                @if (! $person->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.users.role', $person) }}">@csrf<select name="role" class="select h-9 w-auto text-sm" onchange="this.form.submit()" aria-label="Role for {{ $person->name }}">@foreach (\App\Domain\Identity\Enums\UserRole::cases() as $r)<option value="{{ $r->value }}" @selected($person->role === $r)>{{ $r->label() }}</option>@endforeach</select></form>
                                @else<x-ui.badge tone="forest">{{ $person->role->label() }} (you)</x-ui.badge>@endif
                            @else<x-ui.badge tone="ink">{{ $person->role->label() }}</x-ui.badge>@endcan
                        </td>
                        <td class="td text-ink-soft">{{ $person->reports_count }} {{ \Illuminate\Support\Str::plural('report', $person->reports_count) }} · {{ $person->claims_count }} {{ \Illuminate\Support\Str::plural('claim', $person->claims_count) }}</td>
                        <td class="td text-ink-soft">{{ $person->created_at->format('M j, Y') }}</td>
                        <td class="td text-right">
                            @can('manage-settings')
                                @if ($person->isSuspended())
                                    <form method="POST" action="{{ route('admin.users.restore', $person) }}">@csrf<x-ui.button size="sm" variant="secondary">Restore</x-ui.button></form>
                                @elseif (! $person->is(auth()->user()) && ! $person->isAdmin())
                                    <details class="relative inline-block text-left">
                                        <summary class="inline-flex h-9 cursor-pointer list-none items-center rounded-lg border border-danger/40 px-3 text-sm font-semibold text-danger-deep hover:bg-danger-soft">Suspend</summary>
                                        <form method="POST" action="{{ route('admin.users.suspend', $person) }}" class="absolute right-0 z-20 mt-2 w-72 space-y-3 rounded-xl border border-line bg-card p-4 shadow-pop">@csrf
                                            <x-ui.input :name="'reason'" label="Reason" required maxlength="250" />
                                            <x-ui.button size="sm" variant="danger">Suspend account</x-ui.button>
                                        </form>
                                    </details>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>
    <div class="mt-6">{{ $users->links('pagination.brand') }}</div>
</x-layouts.admin>
