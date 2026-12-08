<x-layouts.admin title="Claims" section="claims">
    <x-ui.page-header title="Claims" subtitle="You see risk and status here, never the private answers." />

    <form method="GET" class="mb-5 flex flex-wrap items-center gap-3">
        <select name="status" class="select w-auto" onchange="this.form.submit()"><option value="">Any status</option>@foreach (\App\Domain\Claims\Enums\ClaimStatus::cases() as $s)<option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>@endforeach</select>
        <select name="risk" class="select w-auto" onchange="this.form.submit()"><option value="">Any risk</option>@foreach (\App\Domain\Claims\Enums\RiskLevel::cases() as $r)<option value="{{ $r->value }}" @selected($risk === $r)>{{ $r->label() }}</option>@endforeach</select>
    </form>

    <x-ui.card pad="p-0" class="overflow-x-auto">
        <table class="w-full min-w-[44rem]">
            <thead class="border-b border-line"><tr><th class="th">Item</th><th class="th">Claimant</th><th class="th">Status</th><th class="th">Risk</th><th class="th">Sent</th></tr></thead>
            <tbody class="divide-y divide-line">
                @forelse ($claims as $claim)
                    <tr>
                        <td class="td"><a href="{{ $claim->report->url() }}" class="font-semibold hover:underline">{{ $claim->report->title }}</a><p class="text-xs text-ink-mute">Finder: {{ $claim->report->owner->name }}</p></td>
                        <td class="td">{{ $claim->claimant->name }}</td>
                        <td class="td"><x-ui.badge :tone="$claim->status->tone()" :dot="true">{{ $claim->status->label() }}</x-ui.badge></td>
                        <td class="td"><x-ui.badge :tone="$claim->risk_level->tone()">{{ $claim->risk_level->label() }} · {{ $claim->risk_score }}</x-ui.badge>
                            @if ($claim->risk_level->value !== 'low')<ul class="mt-1.5 space-y-0.5 text-xs text-ink-soft">@foreach (collect($claim->risk_reasons ?? [])->where('good', false)->take(3) as $signal)<li>• {{ $signal['label'] }}</li>@endforeach</ul>@endif</td>
                        <td class="td text-ink-soft">{{ $claim->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-ink-mute">No claims match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.card>
    <div class="mt-6">{{ $claims->links('pagination.brand') }}</div>
</x-layouts.admin>
