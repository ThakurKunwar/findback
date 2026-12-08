@props([
    'action',
    'method' => 'POST',
    'title' => 'Are you sure?',
    'description' => 'This action cannot be undone.',
    'confirmText' => 'Yes, I am sure',
    'variant' => 'danger',
])

<div x-data="{
    open: false,
    submitting: false,
    trigger: null,
    submit() {
        if (this.submitting) return;
        this.submitting = true;
        this.$refs.form.submit();
    },
    close() {
        this.open = false;
        document.body.style.overflow = '';
        this.$nextTick(() => this.trigger?.focus());
    },
    openModal() {
        this.trigger = this.$refs.trigger;
        this.open = true;
        document.body.style.overflow = 'hidden';
        this.$nextTick(() => this.$refs.confirmBtn?.focus());
    }
}" @keydown.escape.window="if (open) close()" class="inline-block">

    <div x-ref="trigger" @click="openModal()" class="cursor-pointer">
        {{ $slot }}
    </div>

    <template x-teleport="body">
        <div x-show="open" class="relative z-50" role="alertdialog" aria-modal="true" :aria-labelledby="$id('title')"
            :aria-describedby="$id('desc')" x-cloak>

            <div x-show="open" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100" class="fixed inset-0 bg-forest/60 backdrop-blur-sm"></div>

            <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
                <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                    <div x-show="open" x-transition:enter="ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        class="relative w-full max-w-sm rounded-2xl bg-card border border-line p-6 shadow-pop text-left">

                        <form x-ref="form" method="POST" action="{{ $action }}" @submit.prevent="submit()">
                            @csrf
                            @if (strtoupper($method) !== 'POST')
                                @method($method)
                            @endif

                            <div class="flex items-start gap-4">
                                <div
                                    class="flex size-10 shrink-0 items-center justify-center rounded-full {{ $variant === 'danger' ? 'bg-danger-soft text-danger-deep' : 'bg-sage-soft text-sage-deep' }}">
                                    <x-icon :name="$variant === 'danger' ? 'warning' : 'info'" class="size-5" />
                                </div>
                                <div class="flex-1">
                                    <h3 :id="$id('title')" class="text-base font-semibold text-ink">
                                        {{ $title }}</h3>
                                    <p :id="$id('desc')" class="mt-1 text-sm text-ink-soft">{{ $description }}</p>
                                </div>
                            </div>

                            <div class="mt-6 flex justify-end gap-3">
                                <button type="button" @click="close()"
                                    class="rounded-xl border border-line px-4 py-2 text-sm font-semibold text-ink hover:bg-line-soft">
                                    Cancel
                                </button>
                                <button x-ref="confirmBtn" type="submit" :disabled="submitting"
                                    class="rounded-xl px-4 py-2 text-sm font-semibold text-paper transition disabled:opacity-50 {{ $variant === 'danger' ? 'bg-danger hover:bg-danger-deep' : 'bg-forest hover:bg-forest-hover' }}">
                                    <span x-show="!submitting">{{ $confirmText }}</span>
                                    <span x-show="submitting" x-cloak>Working…</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
