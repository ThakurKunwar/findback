@php
    $isLost = $report->type->value === 'lost';
    $steps = $isLost ? ['Reported', 'Matched', 'Returned'] : ['Posted', 'Claimed', 'Returned'];
    $stepIndex = match ($report->status->value) {
        'claim_in_progress' => 1,
        'resolved' => 2,
        default => 0,
    };
    $shareText =
        ($isLost ? 'Lost: ' : 'Found: ') .
        $report->title .
        ' near ' .
        $report->location->displayName() .
        '. Can you help? ' .
        $report->url();
    $manage =
        $isOwner &&
        (Gate::allows('update', $report) || Gate::allows('renew', $report) || Gate::allows('close', $report));
@endphp
<x-layouts.app :title="$report->title" :description="\Illuminate\Support\Str::limit($report->description, 150)">
    {{-- Smart Back Button: Only shows on mobile if coming from the main Browse list --}}
    @php
        $previousUrl = url()->previous();
        $isInternal = str_contains($previousUrl, config('app.url'));
        $backUrl = $isInternal ? $previousUrl : route('reports.index');
        // Hide on desktop if it's just going back to the main browse feed
        $isRedundant = str_ends_with($backUrl, route('reports.index'));
        $visibilityClass = $isRedundant ? 'lg:hidden' : '';
    @endphp

    <a href="{{ $backUrl }}"
        class="mb-5 inline-flex items-center justify-center size-10 rounded-full bg-card border border-line text-ink-soft hover:text-ink shadow-sm {{ $visibilityClass }}"
        aria-label="Go back">
        <x-icon name="arrow-left" class="size-5" />
    </a>

    <div class="grid gap-8 lg:grid-cols-[1fr_22rem]" x-data="{ flag: false }">
        {{-- Photos + details --}}
        <div class="min-w-0 space-y-6">
            <div x-data="{ current: 0, total: {{ $report->media->count() }} }" class="space-y-3">
                <div class="relative aspect-[4/3] overflow-hidden rounded-3xl border border-line bg-line-soft">
                    @forelse ($report->media as $i => $photo)
                        <img x-show="current === {{ $i }}" @if ($i > 0) x-cloak @endif
                            src="{{ $photo->url() }}" alt="{{ $report->title }}, photo {{ $i + 1 }}"
                            class="absolute inset-0 size-full object-contain">
                    @empty
                        <div class="grid size-full place-items-center text-ink-mute/50" aria-hidden="true"><x-icon
                                name="photo" class="size-16" /></div>
                    @endforelse
                    @if ($report->media->count() > 1)
                        <button type="button" x-on:click="current = (current - 1 + total) % total"
                            class="absolute left-3 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-card/95 shadow-pop hover:bg-card"
                            aria-label="Previous photo"><x-icon name="arrow-left" /></button>
                        <button type="button" x-on:click="current = (current + 1) % total"
                            class="absolute right-3 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-card/95 shadow-pop hover:bg-card"
                            aria-label="Next photo"><x-icon name="arrow-right" /></button>
                    @endif
                </div>
                @if ($report->media->count() > 1)
                    <div class="flex gap-2 overflow-x-auto pb-1">
                        @foreach ($report->media as $i => $photo)
                            <button type="button" x-on:click="current = {{ $i }}"
                                class="size-16 shrink-0 overflow-hidden rounded-xl border-2 transition"
                                x-bind:class="current === {{ $i }} ? 'border-forest' :
                                    'border-transparent opacity-60 hover:opacity-100'"
                                aria-label="Photo {{ $i + 1 }}"><img src="{{ $photo->url() }}" alt=""
                                    class="size-full object-cover"></button>
                        @endforeach
                    </div>
                @endif
            </div>

            <x-ui.card>
                <h2 class="text-lg font-semibold">Details</h2>
                <p class="mt-3 whitespace-pre-line text-ink-soft">{{ $report->description }}</p>
                <dl class="mt-6 grid gap-x-8 gap-y-4 border-t border-line pt-6 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-ink-mute">
                            {{ $isLost ? 'Lost near' : 'Found near' }}</dt>
                        <dd class="mt-0.5 font-medium">{{ $report->location->displayName() }}@if ($report->location_hint)
                                <span
                                    class="block text-sm font-normal text-ink-soft">{{ $report->location_hint }}</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-ink-mute">
                            {{ $isLost ? 'Date lost' : 'Date found' }}</dt>
                        <dd class="mt-0.5 font-medium">{{ $report->occurred_on->format('F j, Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-ink-mute">Category</dt>
                        <dd class="mt-0.5 font-medium">{{ $report->category->name }}</dd>
                    </div>
                    @if ($report->brand)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-ink-mute">Brand</dt>
                            <dd class="mt-0.5 font-medium">{{ $report->brand }}</dd>
                        </div>
                    @endif
                    @if ($report->color)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-ink-mute">Colour</dt>
                            <dd class="mt-0.5 font-medium">{{ $report->color }}</dd>
                        </div>
                    @endif
                </dl>
            </x-ui.card>
        </div>

        {{-- Action panel --}}
        <aside class="min-w-0 lg:sticky lg:top-24 lg:self-start">
            <x-ui.card class="space-y-5">
                <div class="flex flex-wrap items-center gap-2"><x-report.type-badge
                        :report="$report" /><x-report.status-badge :report="$report" /></div>
                <h1 class="text-2xl font-bold leading-tight">{{ $report->title }}</h1>

                <div class="flex items-center gap-3 border-y border-line py-4">
                    <x-ui.avatar :name="$report->owner->name" />
                    <div class="min-w-0 text-sm">
                        <p class="truncate font-semibold">
                            {{ \Illuminate\Support\Str::before($report->owner->name, ' ') }}</p>
                        <p class="flex items-center gap-1 text-xs text-sage-deep"><x-icon name="shield-check"
                                class="size-3.5" />Verified email</p>
                    </div>
                    <p class="ml-auto text-xs text-ink-mute">
                        {{ $report->published_at?->diffForHumans() ?? $report->created_at->diffForHumans() }}</p>
                </div>

                @unless ($isLost)
                    <x-ui.stepper :steps="$steps" :current="$stepIndex" />
                @endunless

                <div class="space-y-3">
                    @if ($myClaim)
                        {{-- 1. Check if already claimed FIRST --}}
                        <x-ui.button size="lg" class="w-full" variant="secondary" :href="route('claims.show', $myClaim)">
                            View my claim
                        </x-ui.button>
                    @elseif ($canClaim)
                        {{-- 2. If not claimed, and allowed, show Claim --}}
                        <x-ui.button size="lg" class="w-full" :href="route('claims.create', $report)">
                            Claim this item
                        </x-ui.button>
                        <p class="text-center text-xs text-ink-mute">You'll answer the finder's private questions.</p>
                    @elseif (!auth()->check() && !$isLost && $report->status->value === 'open')
                        {{-- 3. Guest + Found item --}}
                        <x-ui.button size="lg" class="w-full" :href="route('login')">
                            Sign in to claim
                        </x-ui.button>
                    @elseif (!auth()->check() && $isLost)
                        {{-- 4. Guest + Lost item --}}
                        <x-ui.button size="lg" class="w-full" variant="secondary" :href="route('register')">
                            Join to help
                        </x-ui.button>
                    @endif

                    @if ($isOwner)
                        @can('viewMatches', $report)
                            <x-ui.button size="lg" class="w-full" :href="route('reports.matches', $report)" icon="sparkles">See
                                matches</x-ui.button>
                        @endcan
                        @if (!$isLost && $activeClaims > 0)
                            <x-ui.button size="lg" class="w-full" :href="route('claims.index')">Review {{ $activeClaims }}
                                {{ \Illuminate\Support\Str::plural('claim', $activeClaims) }}</x-ui.button>
                        @endif
                    @endif

                    {{-- 1. MANAGE DROPDOWN (Owner Only) --}}
                    @if ($manage)
                        <x-ui.dropdown width="w-full" align="left" class="w-full">
                            <x-slot:trigger>
                                <x-ui.button type="button" variant="secondary" class="w-full"
                                    iconRight="chevron-down">Manage</x-ui.button>
                            </x-slot:trigger>

                            @can('update', $report)
                                <a href="{{ route('reports.edit', $report) }}" class="menu-item">
                                    <x-icon name="pencil" class="size-4.5 text-ink-mute" />Edit
                                </a>
                            @endcan

                            @can('renew', $report)
                                <form method="POST" action="{{ route('reports.renew', $report) }}">
                                    @csrf
                                    <button class="menu-item"><x-icon name="refresh"
                                            class="size-4.5 text-ink-mute" />Renew</button>
                                </form>
                            @endcan

                            @if ($isLost)
                                <a href="{{ route('reports.poster', $report) }}" target="_blank" class="menu-item">
                                    <x-icon name="printer" class="size-4.5 text-ink-mute" />Print poster
                                </a>
                            @endif

                            @can('close', $report)
                                <div class="my-1 h-px bg-line"></div>
                                <x-ui.confirm-form action="{{ route('reports.close', $report) }}" method="POST"
                                    title="Close this report?"
                                    description="This cannot be undone. The item will be removed from the public feed and marked as resolved."
                                    confirmText="Yes, close it" variant="danger">

                                    <button class="menu-item text-danger-deep w-full text-left">
                                        <x-icon name="x" class="size-4.5" />Close report
                                    </button>
                                </x-ui.confirm-form>
                            @endcan
                        </x-ui.dropdown>
                    @endif

                    {{-- 2. SHARE DROPDOWN (Everyone) --}}
                    <x-ui.dropdown width="w-full" align="left" class="w-full">
                        <x-slot:trigger>
                            <x-ui.button type="button" variant="secondary" class="w-full"
                                iconRight="chevron-down">Share</x-ui.button>
                        </x-slot:trigger>

                        <a href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener"
                            class="menu-item">
                            <x-icon name="share" class="size-4.5 text-ink-mute" />Share on WhatsApp
                        </a>

                        <button type="button" class="menu-item" x-data="{ copied: false }"
                            x-on:click.stop="navigator.clipboard.writeText('{{ $report->url() }}').then(() => { copied = true; setTimeout(() => copied = false, 1800) })">
                            <x-icon name="link" class="size-4.5 text-ink-mute" />
                            <span x-text="copied ? 'Copied' : 'Copy link'">Copy link</span>
                        </button>
                    </x-ui.dropdown>

                    {{-- 3. REPORT A PROBLEM (Standalone subtle link) --}}
                    @if ($canFlag)
                        <div class="pt-2 text-center">
                            <button type="button" x-on:click="flag = true"
                                class="inline-flex items-center gap-1.5 text-xs font-medium text-ink-mute transition hover:text-danger-deep">
                                <x-icon name="flag" class="size-3.5" /> Report a problem
                            </button>
                        </div>
                    @endif
                </div>
            </x-ui.card>
        </aside>

        {{-- Report a problem --}}
        @if ($canFlag)
            <div x-cloak x-show="flag" class="fixed inset-0 z-50 grid place-items-center p-4" role="dialog"
                aria-modal="true" aria-label="Report a problem" x-on:keydown.escape.window="flag = false">
                <div class="absolute inset-0 bg-forest/50" x-on:click="flag = false"></div>
                <form method="POST" action="{{ route('reports.flag', $report) }}"
                    class="relative w-full max-w-md space-y-4 rounded-2xl border border-line bg-card p-6 shadow-pop">
                    @csrf
                    <h2 class="text-lg font-bold">Report a problem</h2>
                    <x-ui.select name="reason" label="What's wrong?">
                        @foreach ($flagReasons as $reason)
                            <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.textarea name="details" label="Details" :optional="true" />
                    <div class="flex justify-end gap-2"><x-ui.button type="button" variant="ghost"
                            x-on:click="flag = false">Cancel</x-ui.button><x-ui.button>Send</x-ui.button></div>
                </form>
            </div>
        @endif
    </div>
</x-layouts.app>
