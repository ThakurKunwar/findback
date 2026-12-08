@php
    $isFound = $this->isFound();
    $editing = $this->isEditing();
@endphp
<div class="mx-auto max-w-2xl" x-data="{ confirmPhotoId: null }">
    <x-ui.page-header :title="$editing ? 'Edit report' : ($isFound ? 'I found something' : 'I lost something')" :back="$editing ? $report->url() : route('home')" :backLabel="$editing ? 'Back' : 'Home'" />

    @error('form')
        <div
            class="mb-5 flex gap-3 rounded-2xl border border-danger/40 bg-danger-soft p-4 text-sm font-medium text-danger-deep">
            <x-icon name="warning" class="mt-0.5 size-5 shrink-0" />{{ $message }}
        </div>
    @enderror

    <form wire:submit="save" class="space-y-5">
        <x-ui.card class="space-y-5">
            <h2 class="text-lg font-semibold">The item</h2>
            <div>
                <label class="label" for="title">What is it?</label>
                <input id="title" type="text" wire:model="title" maxlength="120"
                    placeholder="Black leather wallet" class="input">
                @error('title')
                    <p class="error-text">{{ $message }}</p>
                @enderror
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="category">Category</label>
                    <select id="category" wire:model="categoryId" class="select">
                        <option value="">Choose…</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('categoryId')
                        <p class="error-text">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="label" for="occurredOn">{{ $isFound ? 'Date found' : 'Date lost' }}</label>
                    <input id="occurredOn" type="date" wire:model="occurredOn" max="{{ now()->toDateString() }}"
                        class="input">
                    @error('occurredOn')
                        <p class="error-text">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            <div>
                <label class="label" for="description">Description</label>
                <textarea id="description" wire:model="description" rows="3" maxlength="2000" class="textarea"></textarea>
                <p class="hint">No phone numbers or emails.@if ($isFound)
                        Keep private details for the questions below.
                    @endif
                </p>
                @error('description')
                    <p class="error-text">{{ $message }}</p>
                @enderror
            </div>
            <div x-data="{ more: {{ $brand !== '' || $color !== '' ? 'true' : 'false' }} }">
                <button type="button" x-on:click="more = !more"
                    class="text-sm font-semibold underline-offset-2 hover:underline"
                    x-text="more ? 'Hide brand and colour' : 'Add brand or colour'"></button>
                <div x-show="more" x-cloak class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div><label class="label" for="brand">Brand</label><input id="brand" type="text"
                            wire:model="brand" maxlength="80" class="input">
                        @error('brand')
                            <p class="error-text">{{ $message }}</p>
                        @enderror
                    </div>
                    <div><label class="label" for="color">Colour</label><input id="color" type="text"
                            wire:model="color" maxlength="40" class="input">
                        @error('color')
                            <p class="error-text">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card class="space-y-5">
            <h2 class="text-lg font-semibold">Where</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="locationId">Area</label>
                    <select id="locationId" wire:model="locationId" class="select">
                        <option value="">Choose…</option>
                        @foreach ($cities as $city)
                            <optgroup label="{{ $city->name }}">
                                @foreach ($city->children as $area)
                                    <option value="{{ $area->id }}">{{ $area->name }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('locationId')
                        <p class="error-text">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="label" for="locationHint">Landmark</label>
                    <input id="locationHint" type="text" wire:model="locationHint" maxlength="160"
                        placeholder="Near the bus stop" class="input">
                    @error('locationHint')
                        <p class="error-text">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </x-ui.card>

        @if ($isFound && !$editing)
            <x-ui.card class="space-y-4">
                <div>
                    <h2 class="flex items-center gap-2 text-lg font-semibold"><x-icon name="lock"
                            class="size-5" />Private questions</h2>
                    <p class="mt-1 text-sm text-ink-soft">Ask something only the owner would know. Only you see the
                        answers.</p>
                </div>
                @foreach ($questions as $i => $question)
                    <div class="space-y-2 rounded-xl border border-line bg-paper p-3"
                        wire:key="question-{{ $i }}">
                        <div class="flex items-center justify-between"><span
                                class="text-xs font-semibold text-ink-mute">Question {{ $i + 1 }}</span>
                            @if (count($questions) > config('findback.verification.min_questions'))
                                <button type="button" class="text-xs font-semibold text-danger-deep hover:underline"
                                    wire:click="removeQuestion({{ $i }})">Remove</button>
                            @endif
                        </div>
                        <input type="text" wire:model="questions.{{ $i }}.prompt" maxlength="160"
                            placeholder="e.g. What's inside?" class="input"
                            aria-label="Question {{ $i + 1 }}">
                        @error('questions.' . $i . '.prompt')
                            <p class="error-text">{{ $message }}</p>
                        @enderror
                        <input type="text" wire:model="questions.{{ $i }}.answer" maxlength="300"
                            placeholder="Answer" class="input" aria-label="Answer {{ $i + 1 }}">
                        @error('questions.' . $i . '.answer')
                            <p class="error-text">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
                @error('questions')
                    <p class="error-text">{{ $message }}</p>
                @enderror
                @if (count($questions) < config('findback.verification.max_questions'))
                    <button type="button" wire:click="addQuestion"
                        class="inline-flex items-center gap-1.5 text-sm font-semibold underline-offset-2 hover:underline"><x-icon
                            name="plus" class="size-4" />Add another question</button>
                @endif
            </x-ui.card>
        @endif

        <x-ui.card class="space-y-4">
            <h2 class="text-lg font-semibold">Photos</h2>

            @if ($existingPhotos->isNotEmpty())
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($existingPhotos as $photo)
                        <div class="relative overflow-hidden rounded-xl border border-line"
                            wire:key="photo-{{ $photo->public_id }}">
                            <img src="{{ $photo->url() }}" alt=""
                                class="aspect-[4/3] size-full object-cover">

                            {{-- ADDED: The Cover Badge --}}
                            @if ($loop->first)
                                <span
                                    class="absolute left-2 top-2 rounded-md bg-forest px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-paper shadow-sm">
                                    Cover
                                </span>
                            @endif

                            <div
                                class="absolute inset-x-0 bottom-0 flex justify-between bg-linear-to-t from-forest/80 to-transparent p-2 text-paper">
                                <span class="flex gap-1">
                                    {{-- UPDATED: Disable left arrow if it's the first photo --}}
                                    <button type="button" wire:click="movePhoto('{{ $photo->public_id }}', -1)"
                                        @if ($loop->first) disabled @endif
                                        class="grid size-7 place-items-center rounded-lg bg-paper/20 hover:bg-paper/35 disabled:opacity-30 disabled:cursor-not-allowed"
                                        aria-label="Move earlier"><x-icon name="arrow-left"
                                            class="size-4" /></button>

                                    {{-- UPDATED: Disable right arrow if it's the last photo --}}
                                    <button type="button" wire:click="movePhoto('{{ $photo->public_id }}', 1)"
                                        @if ($loop->last) disabled @endif
                                        class="grid size-7 place-items-center rounded-lg bg-paper/20 hover:bg-paper/35 disabled:opacity-30 disabled:cursor-not-allowed"
                                        aria-label="Move later"><x-icon name="arrow-right" class="size-4" /></button>
                                </span>
                                <button type="button" @click="confirmPhotoId = '{{ $photo->public_id }}'"
                                    class="grid size-7 place-items-center rounded-lg bg-danger hover:bg-danger-deep"
                                    aria-label="Remove photo"><x-icon name="trash" class="size-4" /></button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div x-data="{ over: false }" x-on:dragover.prevent="over = true" x-on:dragleave.prevent="over = false"
                x-on:drop="over = false"
                class="relative rounded-2xl border-2 border-dashed p-6 text-center transition"
                x-bind:class="over ? 'border-forest bg-sage-soft' : 'border-line hover:border-forest/50'">
                <input type="file" wire:model="photos" multiple accept="image/jpeg,image/png,image/webp"
                    class="absolute inset-0 size-full cursor-pointer opacity-0" aria-label="Upload photos">
                <x-icon name="camera" class="mx-auto size-7 text-ink-mute" />
                <p class="mt-2 text-sm font-semibold">Add photos</p>
                <p class="text-xs text-ink-mute">Up to {{ config('findback.reports.max_photos') }}</p>
                <div wire:loading wire:target="photos" class="mt-2 text-xs font-medium">Uploading…</div>
            </div>
            @error('photos')
                <p class="error-text">{{ $message }}</p>
            @enderror
            @error('photos.*')
                <p class="error-text">{{ $message }}</p>
            @enderror

            @if ($photos !== [])
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($photos as $i => $photo)
                        <div class="relative overflow-hidden rounded-xl border border-line"
                            wire:key="new-photo-{{ $i }}">
                            @if ($photo->isPreviewable())
                                <img src="{{ $photo->temporaryUrl() }}" alt=""
                                    class="aspect-[4/3] size-full object-cover">
                            @else
                                <div
                                    class="grid aspect-[4/3] place-items-center p-3 text-center text-xs font-medium text-danger-deep">
                                    {{ $photo->getClientOriginalName() }} is not a photo</div>
                            @endif
                            <button type="button" wire:click="removeNewPhoto({{ $i }})"
                                class="absolute right-2 top-2 grid size-7 place-items-center rounded-lg bg-forest/80 text-paper hover:bg-forest"
                                aria-label="Remove"><x-icon name="x" class="size-4" /></button>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        <div
            class="sticky bottom-20 z-30 flex items-center justify-end gap-3 rounded-2xl border border-line bg-card/95 p-3 shadow-pop backdrop-blur md:bottom-4">
            <x-ui.button variant="ghost" :href="$editing ? $report->url() : route('home')">Cancel</x-ui.button>
            <x-ui.button size="lg" wire:loading.attr="disabled" wire:target="save,photos"><span
                    wire:loading.remove wire:target="save">{{ $editing ? 'Save' : 'Publish' }}</span><span
                    wire:loading wire:target="save">Saving…</span></x-ui.button>
        </div>
    </form>

    {{-- Premium confirmation modal for photo deletion --}}
    <template x-teleport="body">
        <div x-show="confirmPhotoId !== null"
            @keydown.escape.window="confirmPhotoId = null; document.body.style.overflow = ''" class="relative z-50"
            role="alertdialog" aria-modal="true" x-cloak>

            <div x-show="confirmPhotoId !== null" x-transition.opacity
                class="fixed inset-0 bg-forest/60 backdrop-blur-sm"></div>

            <div class="fixed inset-0 z-10 flex min-h-full items-center justify-center p-4">
                <div x-show="confirmPhotoId !== null" x-transition x-init="$watch('confirmPhotoId', v => document.body.style.overflow = v ? 'hidden' : '')"
                    class="relative w-full max-w-sm rounded-2xl bg-card border border-line p-6 shadow-pop">
                    <h3 class="text-lg font-semibold text-ink">Remove this photo?</h3>
                    <p class="mt-2 text-sm text-ink-soft">This photo will be permanently deleted. This cannot be
                        undone.</p>
                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" @click="confirmPhotoId = null"
                            class="rounded-xl border border-line px-4 py-2 text-sm font-semibold text-ink hover:bg-line-soft">
                            Cancel
                        </button>
                        <button type="button"
                            @click="const id = confirmPhotoId; confirmPhotoId = null; $wire.removePhoto(id)"
                            class="rounded-xl bg-danger px-4 py-2 text-sm font-semibold text-paper hover:bg-danger-deep">
                            Yes, remove it
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>

</div>
