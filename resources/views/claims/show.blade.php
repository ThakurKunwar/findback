@php
    $steps = ['Sent', 'Approved', 'Handover', 'Done'];
    $stepIndex = match ($claim->status->value) {
        'approved' => 2,
        'completed' => 4,
        default => 1,
    };
    $closed = in_array($claim->status->value, ['rejected', 'withdrawn', 'superseded'], true);
    $risky = $claim->risk_level->value === 'high';
    $signals = $claim->risk_reasons ?? [];
@endphp

<x-layouts.app title="Claim" :noindex="true">
    @php
        // If they came from within the app (like a notification or a report), go back there.
        // Otherwise, fallback to the Claims index.
        $backUrl = str_contains(url()->previous(), config('app.url')) ? url()->previous() : route('claims.index');
    @endphp

    <x-ui.page-header :title="$claim->report->title" :subtitle="$isFinder ? 'Claimed by ' . \Illuminate\Support\Str::before($claim->claimant->name, ' ') : 'Your claim'" :back="$backUrl" backLabel="Back">
        <x-ui.badge :tone="$claim->status->tone()" :dot="true" class="text-sm">{{ $claim->status->label() }}</x-ui.badge>
    </x-ui.page-header>

    @unless ($closed)
        <x-ui.card class="mb-6"><x-ui.stepper :steps="$steps" :current="$stepIndex" /></x-ui.card>
    @endunless

    <div class="grid gap-6 lg:grid-cols-[1fr_21rem]">

        {{-- ========================================== --}}
        {{-- LEFT COLUMN (RESTORED)                    --}}
        {{-- ========================================== --}}
        <div class="min-w-0 space-y-6">
            @if ($isFinder && $claim->status->isActive())
                {{-- Verification check --}}
                <section
                    class="rounded-2xl border p-5 {{ $risky ? 'border-danger/40 bg-danger-soft' : ($claim->risk_level->value === 'medium' ? 'border-amber-deep/30 bg-amber-soft' : 'border-sage bg-sage-soft') }}">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="flex items-center gap-2 text-lg font-semibold"><x-icon :name="$risky ? 'warning' : 'shield-check'"
                                class="size-5" />Verification check</h2>
                        <x-ui.badge :tone="$claim->risk_level->tone()">{{ $claim->risk_level->label() }}</x-ui.badge>
                    </div>
                    @if ($signals !== [])
                        <ul class="mt-3 space-y-1.5 text-sm">
                            @foreach ($signals as $signal)
                                <li class="flex items-start gap-2"><x-icon :name="$signal['good'] ? 'check' : 'warning'"
                                        class="mt-0.5 size-4 shrink-0 {{ $signal['good'] ? 'text-sage-deep' : 'text-clay-deep' }}" /><span>{{ $signal['label'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif

            @if ($claim->message || $claim->decision_note)
                <x-ui.card class="space-y-4">
                    @if ($claim->message)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-ink-mute">Message</p>
                            <p class="mt-1 whitespace-pre-line">{{ $claim->message }}</p>
                        </div>
                    @endif
                    @if ($claim->decision_note)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-ink-mute">Note from the finder
                            </p>
                            <p class="mt-1 whitespace-pre-line">{{ $claim->decision_note }}</p>
                        </div>
                    @endif
                </x-ui.card>
            @endif

            @if ($isFinder)
                <section>
                    <h2 class="text-lg font-semibold">Compare the answers</h2>
                    <div class="mt-4 space-y-3">
                        @foreach ($claim->answers as $i => $answer)
                            <x-ui.card pad="p-4 sm:p-5">
                                <div class="flex items-start justify-between gap-3">
                                    <p class="font-semibold"><span
                                            class="mr-1.5 text-ink-mute">{{ $i + 1 }}.</span>{{ $answer->question->prompt }}
                                    </p><x-ui.meter :value="$answer->similarity" />
                                </div>
                                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                    <div class="rounded-xl bg-paper p-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-mute">Your
                                            answer</p>
                                        <p class="mt-1 break-words font-medium">{{ $answer->question->answer }}</p>
                                    </div>
                                    <div
                                        class="rounded-xl p-3 {{ $answer->similarity >= $hintPercent ? 'bg-sage-soft' : 'bg-clay-soft' }}">
                                        <p
                                            class="text-[11px] font-semibold uppercase tracking-wide {{ $answer->similarity >= $hintPercent ? 'text-sage-deep' : 'text-clay-deep' }}">
                                            Their answer</p>
                                        <p class="mt-1 break-words font-medium">{{ $answer->answer }}</p>
                                    </div>
                                </div>
                            </x-ui.card>
                        @endforeach
                    </div>
                </section>
            @else
                <x-ui.card class="flex gap-4">
                    <span
                        class="grid size-10 shrink-0 place-items-center rounded-xl bg-sage-soft text-sage-deep"><x-icon
                            name="shield-check" class="size-5" /></span>
                    <div>
                        <p class="font-semibold">
                            {{ match ($claim->status->value) {'pending' => 'The finder is reviewing your answers.','approved' => 'Approved. Arrange the handover.','completed' => 'Done. Enjoy getting it back.',default => 'This claim is closed.'} }}
                        </p>
                        <p class="mt-0.5 text-sm text-ink-soft">
                            {{ match ($claim->status->value) {'pending' => "We'll notify you when they decide.",'approved' => 'Chat, meet in a public place and show your code.',default => ''} }}
                        </p>
                    </div>
                </x-ui.card>
            @endif

            @can('viewChat', $claim)
                {{-- Only show the chat if it's currently active, OR if there is history to read --}}
                @if ($claim->messages()->exists() || Gate::allows('message', $claim))
                    <livewire:claim-chat :claim="$claim" />
                @endif
            @endcan
        </div>

        {{-- ========================================== --}}
        {{-- RIGHT COLUMN (ASIDE)                       --}}
        {{-- ========================================== --}}
        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">

            {{-- ✅ DECISION PANEL --}}
            @can('decide', $claim)
                <x-ui.card>
                    <h2 class="text-lg font-semibold">Your decision</h2>
                    @if ($claim->status->value === 'pending')
                        <form method="POST" action="{{ route('claims.approve', $claim) }}" class="mt-4 space-y-3">@csrf
                            @if ($risky)
                                <label
                                    class="flex cursor-pointer items-start gap-2.5 rounded-xl bg-danger-soft p-3 text-sm text-danger-deep">
                                    <input type="checkbox" name="acknowledge_risk" value="1" required
                                        class="mt-0.5 size-4 rounded border-danger text-forest focus:ring-sage">
                                    <span>I've read the warnings and still want to approve.</span>
                                </label>
                            @endif
                            <x-ui.button size="lg" class="w-full">Approve</x-ui.button>
                        </form>
                        <div class="my-4 h-px bg-line"></div>
                    @endif
                    <form method="POST" action="{{ route('claims.reject', $claim) }}"
                        class="space-y-3 {{ $claim->status->value === 'pending' ? '' : 'mt-4' }}">@csrf
                        <x-ui.textarea name="note" label="Reason" :optional="true" />
                        <x-ui.button variant="danger-outline"
                            class="w-full">{{ $claim->status->value === 'approved' ? 'Cancel approval' : 'Reject' }}</x-ui.button>
                    </form>
                </x-ui.card>
            @endcan

            {{-- ✅ HANDOVER CODE PANEL --}}
            @can('seeHandoverCode', $claim)
                <x-ui.card class="text-center">
                    <p class="text-sm font-semibold">Your handover code</p>
                    <div class="mt-3 flex justify-center gap-1.5">
                        @foreach (str_split((string) $claim->handover_code) as $digit)
                            <span
                                class="grid h-14 w-10 place-items-center rounded-xl bg-forest font-mono text-2xl font-bold text-sage">{{ $digit }}</span>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-ink-mute">Show it in person. Never send it in chat.</p>
                </x-ui.card>
            @endcan

            {{-- ✅ COMPLETE HANDOVER PANEL --}}
            @can('complete', $claim)
                <x-ui.card>
                    <h2 class="text-lg font-semibold">Confirm handover</h2>
                    <p class="mt-1 text-sm text-ink-soft">Enter the code the owner shows you.</p>
                    <form method="POST" action="{{ route('claims.complete', $claim) }}" class="mt-4 space-y-3">@csrf
                        <x-ui.input name="code" label="Code" inputmode="numeric" pattern="[0-9]*" autocomplete="off"
                            placeholder="000000" required class="text-center font-mono text-xl tracking-[0.35em]" />
                        <x-ui.button size="lg" class="w-full">Confirm</x-ui.button>
                    </form>
                </x-ui.card>
            @endcan

            {{-- ✅ WITHDRAW PANEL (Small box) --}}
            @can('withdraw', $claim)
                <div class="flex justify-end pt-2">
                    <x-ui.confirm-form action="{{ route('claims.withdraw', $claim) }}" method="POST"
                        title="Withdraw this claim?" description="You will lose your place in line for this item."
                        confirmText="Yes, withdraw" variant="danger">

                        <x-ui.button variant="danger-outline" class="h-7 px-3 py-1 text-xs w-fit">
                            Withdraw claim
                        </x-ui.button>
                    </x-ui.confirm-form>
                </div>
            @endcan

        </aside>
    </div>
</x-layouts.app>
