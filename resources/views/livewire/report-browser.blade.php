<div x-data="{ dates: {{ $from !== '' || $to !== '' ? 'true' : 'false' }} }">

    <div class="space-y-4">
        <div class="relative">
            <x-icon name="search"
                class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-ink-mute" />
            <input type="search" wire:model.live.debounce.350ms="search" placeholder="Search items" autocomplete="off"
                x-on:keydown.window="if ($event.key === '/' && !['INPUT','TEXTAREA','SELECT'].includes(document.activeElement.tagName)) { $event.preventDefault(); $el.focus() }"
                class="input h-12 rounded-2xl pl-12 text-base">
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="inline-flex rounded-xl border border-line bg-card p-1" role="group" aria-label="Type">
                @foreach (['' => 'All', 'lost' => 'Lost', 'found' => 'Found'] as $value => $label)
                    <button type="button" wire:click="$set('type', '{{ $value }}')"
                        aria-pressed="{{ $type === $value ? 'true' : 'false' }}"
                        class="rounded-lg px-4 py-1.5 text-sm font-semibold transition {{ $type === $value ? 'bg-forest text-paper' : 'text-ink-soft hover:text-ink' }}">{{ $label }}</button>
                @endforeach
            </div>

            <select wire:model.live="categoryId" class="select w-auto min-w-44" aria-label="Category">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>

            <select wire:model.live="locationId" class="select w-auto min-w-44" aria-label="Place">
                <option value="">Anywhere</option>
                @foreach ($cities as $city)
                    <optgroup label="{{ $city->name }}">
                        <option value="{{ $city->id }}">All of {{ $city->name }}</option>
                        @foreach ($city->children as $area)
                            <option value="{{ $area->id }}">{{ $area->name }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>

            <button type="button" x-on:click="dates = !dates"
                class="inline-flex h-11 items-center gap-2 rounded-xl px-3 text-sm font-medium text-ink-soft hover:bg-forest/5"><x-icon
                    name="calendar" class="size-4.5" />Dates</button>

            @if ($type !== '' || $categoryId !== '' || $locationId !== '' || $from !== '' || $to !== '' || $search !== '')
                <button type="button" wire:click="clear"
                    class="text-sm font-semibold underline-offset-2 hover:underline">Clear</button>
            @endif
        </div>

        <div x-cloak x-show="dates" class="flex flex-wrap items-end gap-3">
            <div><label class="label" for="from">From</label><input id="from" type="date"
                    wire:model.live="from" class="input w-44"></div>
            <div><label class="label" for="to">Until</label><input id="to" type="date"
                    wire:model.live="to" class="input w-44"></div>
        </div>
    </div>

    <div class="mt-8" aria-live="polite">
        <p class="mb-4 flex items-center gap-3 text-sm text-ink-soft"><span><strong
                    class="font-semibold text-ink">{{ number_format($reports->total()) }}</strong>
                {{ \Illuminate\Support\Str::plural('result', $reports->total()) }}</span><span wire:loading.delay
                class="text-xs text-ink-mute">Updating…</span></p>

        @if ($reports->isEmpty())
            <x-ui.empty icon="search" title="No results"
                text="Try fewer filters, or post a report and we'll alert you.">
                <x-ui.button type="button" variant="secondary" wire:click="clear">Clear filters</x-ui.button>
                <x-ui.button :href="auth()->check() ? route('reports.create', 'lost') : route('register')">I lost something</x-ui.button>
            </x-ui.empty>
        @else
            <div class="grid gap-5 transition-opacity sm:grid-cols-2 lg:grid-cols-3" wire:loading.class="opacity-60">
                @foreach ($reports as $report)
                    <div wire:key="report-{{ $report->id }}"><x-report.card :report="$report" /></div>
                @endforeach
            </div>
            <div class="mt-8">{{ $reports->links('pagination.livewire-brand') }}</div>
        @endif
    </div>
</div>
