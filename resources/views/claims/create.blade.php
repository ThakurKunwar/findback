<x-layouts.app title="Claim this item" :noindex="true">
    <div class="mx-auto max-w-xl">
        <x-ui.page-header title="Prove it's yours" subtitle="Answer from memory. Wrong guesses count against you." :back="$report->url()" backLabel="Back" />

        @php($cover = $report->media->first())
        <div class="mb-6 flex items-center gap-4 rounded-2xl border border-line bg-card p-3">
            <span class="block size-16 shrink-0 overflow-hidden rounded-xl bg-line-soft">@if ($cover)<img src="{{ $cover->url() }}" alt="" class="size-full object-cover">@else<span class="grid size-full place-items-center text-ink-mute/50"><x-icon name="photo" class="size-7" /></span>@endif</span>
            <div class="min-w-0"><p class="truncate font-semibold">{{ $report->title }}</p><p class="truncate text-sm text-ink-soft">{{ $report->location->displayName() }}</p></div>
        </div>

        <form method="POST" action="{{ route('claims.store', $report) }}" class="space-y-5">
            @csrf
            @foreach ($questions as $i => $question)
                <x-ui.input :name="'answers['.$question->id.']'" :errorKey="'answers.'.$question->id" :label="($i + 1).'. '.$question->prompt" :value="old('answers.'.$question->id)" required maxlength="300" />
            @endforeach
            <x-ui.textarea name="message" label="Message to the finder" :optional="true">{{ old('message') }}</x-ui.textarea>
            <div class="flex items-center justify-end gap-3 pt-2"><x-ui.button variant="ghost" :href="$report->url()">Cancel</x-ui.button><x-ui.button size="lg">Send claim</x-ui.button></div>
        </form>
    </div>
</x-layouts.app>
