<x-layouts.app :wide="true"
    description="Report what you lost or found. We find the match. Owners prove it is theirs.">

    {{-- Top Grid: Left (Hero + Search) | Right (How it works) --}}
    <div class="grid gap-12 lg:grid-cols-12 lg:gap-16 lg:pt-4">

        {{-- Left Column --}}
        <div class="lg:col-span-7 xl:col-span-8 space-y-12">
            {{-- Hero --}}
            <section>
                <h1 class="max-w-3xl text-[2.9rem] font-bold leading-[1.05] sm:text-6xl xl:text-7xl">
                    Lost something?<br><span class="hl">Get it back.</span>
                </h1>
                <p class="mt-5 max-w-lg text-lg text-ink-soft">Report what you lost or found. We find the match. Owners
                    prove it's theirs.</p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <x-ui.button size="lg" :href="auth()->check() ? route('reports.create', 'lost') : route('register')">I lost something</x-ui.button>
                    <x-ui.button size="lg" variant="secondary" :href="auth()->check() ? route('reports.create', 'found') : route('register')">I found something</x-ui.button>
                </div>

                @if ($stats['returned'] > 0)
                    <p class="mt-5 flex items-center gap-2 text-sm text-ink-soft">
                        <x-icon name="check-circle" class="size-5 text-sage-deep" />
                        <span><strong class="font-semibold text-ink">{{ number_format($stats['returned']) }}</strong>
                            {{ \Illuminate\Support\Str::plural('item', $stats['returned']) }} returned to their
                            owners</span>
                    </p>
                @endif
            </section>

            {{-- Search --}}
            <section class="max-w-2xl">
                <form action="{{ route('reports.index') }}" method="GET" role="search">
                    <div
                        class="flex items-center gap-2 rounded-2xl border border-line bg-card p-2 focus-within:border-forest focus-within:ring-4 focus-within:ring-sage/40">
                        <x-icon name="search" class="ml-2 size-5 text-ink-mute" />
                        <input type="search" name="q" placeholder="Search lost and found items"
                            autocomplete="off"
                            class="h-11 min-w-0 flex-1 bg-transparent text-base placeholder:text-ink-mute focus:outline-none">
                        <x-ui.button>Search</x-ui.button>
                    </div>
                </form>

                {{-- 190 IQ Trending Engine --}}
                <div class="mt-5 flex flex-col gap-3">
                    {{-- Trending Lost --}}
                    @if ($trendingLost->isNotEmpty())
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <span class="flex items-center gap-1.5 font-semibold text-clay-deep">
                                <span class="relative flex size-2">
                                    <span
                                        class="absolute inline-flex size-full animate-ping rounded-full bg-clay opacity-75"></span>
                                    <span class="relative inline-flex size-2 rounded-full bg-clay"></span>
                                </span>
                                Hot Lost
                            </span>
                            @foreach ($trendingLost as $category)
                                <a href="{{ route('reports.index', ['category' => $category->id, 'type' => 'lost']) }}"
                                    class="group flex items-center gap-1.5 rounded-full border border-line bg-card px-3 py-1 font-medium text-ink-soft transition hover:border-clay/50 hover:bg-clay-soft hover:text-clay-deep">
                                    {{ $category->name }}
                                    <span
                                        class="rounded-full bg-paper px-1.5 py-0.5 text-[10px] font-bold text-ink-mute group-hover:bg-white group-hover:text-clay-deep">{{ $category->recent_count }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif

                    {{-- Trending Found --}}
                    @if ($trendingFound->isNotEmpty())
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <span class="flex items-center gap-1.5 font-semibold text-sage-deep">
                                <span class="relative flex size-2">
                                    <span
                                        class="absolute inline-flex size-full animate-ping rounded-full bg-sage opacity-75"></span>
                                    <span class="relative inline-flex size-2 rounded-full bg-sage"></span>
                                </span>
                                Hot Found
                            </span>
                            @foreach ($trendingFound as $category)
                                <a href="{{ route('reports.index', ['category' => $category->id, 'type' => 'found']) }}"
                                    class="group flex items-center gap-1.5 rounded-full border border-line bg-card px-3 py-1 font-medium text-ink-soft transition hover:border-sage/50 hover:bg-sage-soft hover:text-sage-deep">
                                    {{ $category->name }}
                                    <span
                                        class="rounded-full bg-paper px-1.5 py-0.5 text-[10px] font-bold text-ink-mute group-hover:bg-white group-hover:text-sage-deep">{{ $category->recent_count }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- Right Column (How it works) --}}
        <div class="lg:col-span-5 xl:col-span-4">
            <section class="rounded-2xl border border-line bg-paper p-6 lg:bg-transparent lg:border-none lg:p-0">
                <h2 class="text-2xl font-bold">How it works</h2>
                <ol class="mt-6 flex flex-col gap-4">
                    @foreach ([['Report', 'Add a photo and the place.'], ['Match', 'We compare reports and explain why.'], ['Hand over', 'The owner answers private questions. A code confirms it.']] as $i => [$title, $text])
                        <li class="flex gap-4 rounded-2xl border border-line bg-card p-5 shadow-sm">
                            <span
                                class="grid size-8 shrink-0 place-items-center rounded-full bg-sage text-sm font-bold text-forest">{{ $i + 1 }}</span>
                            <div>
                                <p class="text-lg font-semibold leading-tight">{{ $title }}</p>
                                <p class="mt-1 text-sm text-ink-soft">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

    </div> <!-- 👈 TOP GRID CLOSES HERE -->

    {{-- Your Active Reports (Only shows if logged in & has posts) --}}
    @auth
        @if ($myLatest->isNotEmpty())
            <section class="mt-16">
                <div class="flex items-end justify-between gap-4">
                    <h2 class="text-2xl font-bold flex items-center gap-2">
                        Your active reports
                        <x-ui.badge tone="sage" class="text-xs">Yours</x-ui.badge>
                    </h2>
                    <a href="{{ route('reports.mine') }}"
                        class="inline-flex items-center gap-1.5 text-sm font-semibold hover:underline">Manage all<x-icon
                            name="arrow-right" class="size-4" /></a>
                </div>

                {{-- Horizontal Scroll Container --}}
                <div class="mt-6 flex gap-5 overflow-x-auto pb-4 snap-x snap-mandatory scrollbar-hide">
                    @foreach ($myLatest as $report)
                        <div class="w-[85vw] sm:w-[320px] shrink-0 snap-start">
                            <x-report.card :report="$report" />
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    @endauth

    {{-- Latest --}}
    <section class="mt-20">
        <div class="flex items-end justify-between gap-4">
            <h2 class="text-2xl font-bold">Latest</h2>
            <a href="{{ route('reports.index') }}"
                class="inline-flex items-center gap-1.5 text-sm font-semibold hover:underline">See all<x-icon
                    name="arrow-right" class="size-4" /></a>
        </div>

        @if ($latest->isEmpty())
            <x-ui.empty class="mt-6" icon="sparkles" title="Nothing here yet" text="Be the first to post.">
                <x-ui.button :href="auth()->check() ? route('reports.create', 'found') : route('register')">Post an item</x-ui.button>
            </x-ui.empty>
        @else
            <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($latest as $report)
                    <x-report.card :report="$report" />
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.app>
