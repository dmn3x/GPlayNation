<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Store · GPlayNation</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-bg text-fg font-sans antialiased">
    @include('partials.slim-header', ['active' => 'store'])

    <div class="flex flex-col lg:flex-row">
        <aside class="hidden w-[240px] shrink-0 border-r border-[#222224] bg-bg p-4 lg:sticky lg:top-20 lg:flex lg:h-[calc(100dvh-5rem)] lg:flex-col">
            @php
                $q = $filters['q'] ?? (is_string(request('q')) && trim(request('q')) !== '' ? trim(request('q')) : null);
                $selectedGenre = $filters['genre'] ?? (is_string(request('genre')) && in_array(request('genre'), $genres, true) ? request('genre') : null);
                $selectedPrice = $filters['price'] ?? (is_string(request('price')) && in_array(request('price'), ['free', 'under50', '50to150', 'above150'], true) ? request('price') : null);
                $selectedTag = $filters['tag'] ?? (is_string(request('tag')) && trim(request('tag')) !== '' ? trim(request('tag')) : null);
                $selectedSort = $filters['sort'] ?? (is_string(request('sort')) && in_array(request('sort'), ['newest', 'price_asc', 'price_desc', 'name'], true) ? request('sort') : 'newest');
                $sortParam = is_string(request('sort')) && in_array(request('sort'), ['newest', 'price_asc', 'price_desc', 'name'], true) ? request('sort') : null;
                $safeParams = array_filter([
                    'q' => $q,
                    'genre' => $selectedGenre,
                    'price' => $selectedPrice,
                    'tag' => $selectedTag,
                    'sort' => $sortParam,
                ], fn ($v) => $v !== null && $v !== '');
                $hasFilters = filled($q) || filled($selectedGenre) || filled($selectedPrice) || filled($selectedTag);
            @endphp
            <div class="mb-4 flex shrink-0 items-center justify-between gap-2 p-1">
                <div class="flex items-center gap-2">
                    <x-icon name="tags" class="h-4 w-4 text-white/90" />
                    <span class="text-[14px] font-semibold text-white/90">Filters</span>
                </div>
                @if ($hasFilters)
                    <a href="{{ route('store.index', array_filter(['sort' => $sortParam])) }}" class="text-[12px] font-medium text-[#60A5FA] hover:underline">Clear filters</a>
                @endif
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto pr-1">
                <form method="GET" action="{{ route('store.index') }}" id="store-filters">
                    @foreach (['q' => $q, 'tag' => $selectedTag, 'sort' => $sortParam] as $keep => $keepVal)
                        @if (filled($keepVal))
                            <input type="hidden" name="{{ $keep }}" value="{{ $keepVal }}">
                        @endif
                    @endforeach
                    <details open class="gpn-accordion group rounded-xl border border-[#222224] bg-[#161618] p-4">
                        <summary class="flex cursor-pointer list-none select-none items-center justify-between text-[14px] font-medium text-white/80 transition hover:text-white [&::-webkit-details-marker]:hidden">
                            <span>Categories</span>
                            <x-icon name="chevron-down" class="h-4 w-4 text-white/50 transition-transform duration-200 group-open:rotate-180" />
                        </summary>
                        <div class="mt-3 space-y-2">
                            <label class="flex cursor-pointer items-center gap-2">
                                <input type="radio" name="genre" value="" class="peer sr-only" @checked(! $selectedGenre) onchange="this.form.submit()">
                                <span class="grid h-3.5 w-3.5 place-items-center rounded border border-[#27282A] bg-[#161618] peer-checked:border-[#1D4ED8] peer-checked:bg-[#1D4ED8]"></span>
                                <span class="text-[12px] font-medium text-white/60">All</span>
                            </label>
                            @foreach ($genres as $genre)
                                <label class="flex cursor-pointer items-center gap-2">
                                    <input type="radio" name="genre" value="{{ $genre }}" class="peer sr-only" @checked($selectedGenre === $genre) onchange="this.form.submit()">
                                    <span class="grid h-3.5 w-3.5 place-items-center rounded border border-[#27282A] bg-[#161618] peer-checked:border-[#1D4ED8] peer-checked:bg-[#1D4ED8]"></span>
                                    <span class="text-[12px] font-medium text-white/60">{{ $genre }}</span>
                                </label>
                            @endforeach
                        </div>
                    </details>

                    <details open class="gpn-accordion group mt-4 rounded-xl border border-[#222224] bg-[#161618] p-4">
                        <summary class="flex cursor-pointer list-none select-none items-center justify-between text-[14px] font-medium text-white/80 transition hover:text-white [&::-webkit-details-marker]:hidden">
                            <span>Price</span>
                            <x-icon name="chevron-down" class="h-4 w-4 text-white/50 transition-transform duration-200 group-open:rotate-180" />
                        </summary>
                        <div class="mt-3 space-y-2">
                            <label class="flex cursor-pointer items-center gap-2">
                                <input type="radio" name="price" value="" class="peer sr-only" @checked(! $selectedPrice) onchange="this.form.submit()">
                                <span class="grid h-3.5 w-3.5 place-items-center rounded border border-[#27282A] bg-[#161618] peer-checked:border-[#1D4ED8] peer-checked:bg-[#1D4ED8]"></span>
                                <span class="text-[12px] font-medium text-white/60">Any</span>
                            </label>
                            @foreach (['free' => 'Free', 'under50' => 'Under Rp 50rb', '50to150' => 'Rp 50–150rb', 'above150' => 'Above Rp 150rb'] as $value => $label)
                                <label class="flex cursor-pointer items-center gap-2">
                                    <input type="radio" name="price" value="{{ $value }}" class="peer sr-only" @checked($selectedPrice === $value) onchange="this.form.submit()">
                                    <span class="grid h-3.5 w-3.5 place-items-center rounded border border-[#27282A] bg-[#161618] peer-checked:border-[#1D4ED8] peer-checked:bg-[#1D4ED8]"></span>
                                    <span class="text-[12px] font-medium text-white/60">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </details>

                    @if ($tags->isNotEmpty())
                        <details open class="gpn-accordion group mt-4 rounded-xl border border-[#222224] bg-[#161618] p-4">
                            <summary class="flex cursor-pointer list-none select-none items-center justify-between text-[14px] font-medium text-white/80 transition hover:text-white [&::-webkit-details-marker]:hidden">
                                <span>Tags</span>
                                <x-icon name="chevron-down" class="h-4 w-4 text-white/50 transition-transform duration-200 group-open:rotate-180" />
                            </summary>
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @php $withoutTag = array_diff_key($safeParams, ['tag' => true]); @endphp
                                <a href="{{ route('store.index', $withoutTag) }}"
                                   @class([
                                       'rounded-full border px-2.5 py-1 text-[11px] font-medium transition',
                                       'border-[#1D4ED8] bg-[#1D4ED8] text-white' => ! filled($selectedTag),
                                       'border-[#27282A] bg-[#0F0F10] text-white/60 hover:text-white' => filled($selectedTag),
                                   ])>All</a>
                                @foreach ($tags as $tag)
                                    <a href="{{ route('store.index', array_merge($withoutTag, ['tag' => $tag->name])) }}"
                                       @class([
                                           'rounded-full border px-2.5 py-1 text-[11px] font-medium transition',
                                           'border-[#1D4ED8] bg-[#1D4ED8] text-white' => $selectedTag === $tag->name,
                                           'border-[#27282A] bg-[#0F0F10] text-white/60 hover:text-white' => $selectedTag !== $tag->name,
                                       ])>#{{ $tag->name }}</a>
                                @endforeach
                            </div>
                        </details>
                    @endif
                </form>
            </div>

            <div class="mt-3 shrink-0 border-t border-[#222224] pt-3">
                <a href="{{ route('home') }}" class="flex h-[38px] items-center justify-center gap-3 rounded-xl border border-[#27282A] bg-[#161618] text-[14px] font-medium text-white/80 transition hover:border-[#3A3B3F] hover:text-white">
                    <x-icon name="chevron-left" class="h-4 w-4" /> Back
                </a>
            </div>
        </aside>

        <main class="min-w-0 flex-1 p-4 md:p-6">
            <div class="mb-4 flex items-center justify-between gap-3 lg:hidden">
                <a href="{{ route('home') }}" class="inline-flex h-10 items-center gap-2 rounded-xl border border-[#27282A] bg-[#161618] px-3.5 text-[13px] font-medium text-white/80 transition hover:text-white">
                    <x-icon name="chevron-left" class="h-4 w-4" /> Back
                </a>
            </div>
            <details class="gpn-accordion group mb-4 overflow-hidden rounded-xl border border-[#222224] bg-[#161618] lg:hidden">
                <summary class="flex cursor-pointer list-none items-center justify-between p-4 text-[14px] font-semibold text-white/90 [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-2"><x-icon name="tags" class="h-4 w-4 text-white/90" /> Filters</span>
                    <x-icon name="chevron-down" class="h-4 w-4 text-white/50 transition-transform duration-200 group-open:rotate-180" />
                </summary>
                <form method="GET" action="{{ route('store.index') }}" class="space-y-3 border-t border-[#222224] p-4">
                    @foreach (['q' => $q, 'tag' => $selectedTag, 'sort' => $sortParam] as $keep => $keepVal)
                        @if (filled($keepVal))
                            <input type="hidden" name="{{ $keep }}" value="{{ $keepVal }}">
                        @endif
                    @endforeach
                    <div>
                        <p class="mb-2 text-[14px] font-medium text-white/80">Categories</p>
                        <div class="flex flex-wrap gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="genre" value="" class="peer sr-only" @checked(! $selectedGenre) onchange="this.form.submit()">
                                <span class="block rounded-full border border-[#27282A] px-3 py-1.5 text-[12px] font-medium text-white/60 peer-checked:border-[#1D4ED8] peer-checked:bg-[#1D4ED8] peer-checked:text-white">All</span>
                            </label>
                            @foreach ($genres as $genre)
                                <label class="cursor-pointer">
                                    <input type="radio" name="genre" value="{{ $genre }}" class="peer sr-only" @checked($selectedGenre === $genre) onchange="this.form.submit()">
                                    <span class="block rounded-full border border-[#27282A] px-3 py-1.5 text-[12px] font-medium text-white/60 peer-checked:border-[#1D4ED8] peer-checked:bg-[#1D4ED8] peer-checked:text-white">{{ $genre }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <p class="mb-2 text-[14px] font-medium text-white/80">Price</p>
                        <div class="flex flex-wrap gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="price" value="" class="peer sr-only" @checked(! $selectedPrice) onchange="this.form.submit()">
                                <span class="block rounded-full border border-[#27282A] px-3 py-1.5 text-[12px] font-medium text-white/60 peer-checked:border-[#1D4ED8] peer-checked:bg-[#1D4ED8] peer-checked:text-white">Any</span>
                            </label>
                            @foreach (['free' => 'Free', 'under50' => 'Under Rp 50rb', '50to150' => 'Rp 50–150rb', 'above150' => 'Above Rp 150rb'] as $value => $label)
                                <label class="cursor-pointer">
                                    <input type="radio" name="price" value="{{ $value }}" class="peer sr-only" @checked($selectedPrice === $value) onchange="this.form.submit()">
                                    <span class="block rounded-full border border-[#27282A] px-3 py-1.5 text-[12px] font-medium text-white/60 peer-checked:border-[#1D4ED8] peer-checked:bg-[#1D4ED8] peer-checked:text-white">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    @if ($tags->isNotEmpty())
                        <div>
                            <p class="mb-2 text-[14px] font-medium text-white/80">Tags</p>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('store.index', $withoutTag) }}"
                                   @class([
                                       'block rounded-full border px-3 py-1.5 text-[12px] font-medium',
                                       'border-[#1D4ED8] bg-[#1D4ED8] text-white' => ! filled($selectedTag),
                                       'border-[#27282A] text-white/60' => filled($selectedTag),
                                   ])>All</a>
                                @foreach ($tags as $tag)
                                    <a href="{{ route('store.index', array_merge($withoutTag, ['tag' => $tag->name])) }}"
                                       @class([
                                           'block rounded-full border px-3 py-1.5 text-[12px] font-medium',
                                           'border-[#1D4ED8] bg-[#1D4ED8] text-white' => $selectedTag === $tag->name,
                                           'border-[#27282A] text-white/60' => $selectedTag !== $tag->name,
                                       ])>#{{ $tag->name }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @if ($hasFilters)
                        <div class="pt-1">
                            <a href="{{ route('store.index', array_filter(['sort' => $sortParam])) }}" class="text-[12px] font-medium text-[#60A5FA] hover:underline">Clear filters</a>
                        </div>
                    @endif
                </form>
            </details>

            <search class="mb-6 block">
                <div class="rounded-2xl border border-[#222224] bg-[#161618] p-4">
                    <form action="{{ route('store.index') }}" method="GET" class="flex min-h-12 items-center gap-3 rounded-2xl border border-[#222224] bg-[#0F0F10] px-4 py-1.5">
                        @foreach (array_diff_key($safeParams, ['q' => true]) as $key => $value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endforeach
                        <x-icon name="search" class="h-5 w-5 shrink-0 text-white/40" />
                        <label for="store-search" class="sr-only">Search games</label>
                        <input id="store-search" type="search" name="q" value="{{ $q ?? '' }}" placeholder="Search games, genres…" enterkeyhint="search" autocorrect="off" autocapitalize="none" spellcheck="false" class="w-full bg-transparent text-[14px] text-white placeholder:text-white/50 focus:outline-none">
                        @if (filled($q))
                            <a href="{{ route('store.index', array_diff_key($safeParams, ['q' => true])) }}" class="shrink-0 text-xs font-medium text-white/60 hover:text-white">Clear</a>
                        @endif
                        <kbd class="hidden rounded-md bg-white/10 px-2 py-0.5 text-xs text-white/60 sm:inline">⌘K</kbd>
                        <button type="submit" class="shrink-0 rounded-xl bg-[#1D4ED8] px-3.5 py-1.5 text-[12px] font-medium text-white transition hover:brightness-110">Search</button>
                    </form>
                    @if (filled($q))
                        <p class="mt-3 text-[14px] text-white/60">{{ $games->total() }} game{{ $games->total() === 1 ? '' : 's' }} to explore for &ldquo;{{ $q }}&rdquo;</p>
                    @endif
                </div>
            </search>
            <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h1 class="text-[20px] font-bold leading-[28px] text-white md:text-[24px] md:leading-[32px]">Marketplace Home</h1>
                <form method="GET" action="{{ route('store.index') }}">
                    @foreach (array_diff_key($safeParams, ['sort' => true]) as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <label class="flex h-[38px] items-center gap-2 rounded-xl border border-[#222224] bg-[#161618] px-4">
                        <span class="text-[14px] font-medium text-white/80">Sort by:</span>
                        <select name="sort" onchange="this.form.submit()" class="bg-transparent text-[14px] font-medium text-white/80 focus:outline-none">
                            <option value="newest" @selected($selectedSort === 'newest')>Recommended</option>
                            <option value="price_asc" @selected($selectedSort === 'price_asc')>Price: low to high</option>
                            <option value="price_desc" @selected($selectedSort === 'price_desc')>Price: high to low</option>
                            <option value="name" @selected($selectedSort === 'name')>Name A–Z</option>
                        </select>
                    </label>
                </form>
            </div>

            @if ($games->isEmpty())
                <div class="flex flex-col items-center gap-3 rounded-2xl border border-[#27282A] bg-[#161618] px-8 py-16 text-center">
                    <x-icon name="search" class="h-10 w-10 text-white/30" />
                    <h2 class="text-[16px] font-semibold">No games found</h2>
                    <p class="text-sm text-white/60">Try a different search or clear your filters.</p>
                    @if ($hasFilters)
                        <a href="{{ route('store.index', array_filter(['sort' => $sortParam])) }}" class="mt-2 rounded-xl bg-[#1D4ED8] px-4 py-2 text-sm font-medium text-white transition hover:brightness-110">Clear filters</a>
                    @endif
                </div>
            @else
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($games as $game)
                        <a href="{{ route('store.show', $game->slug) }}" class="group block overflow-hidden rounded-2xl border border-[#222224] bg-[#161618] transition hover:border-[#303034]">
                            <div class="relative h-[128px] bg-black">
                                <img src="{{ \App\Support\Media::url($game->cover_path) }}" alt="{{ $game->name }} cover" loading="lazy" class="h-full w-full object-cover opacity-80">
                                <div class="absolute left-2 top-2 flex h-6 items-center gap-1.5 rounded border border-white/10 bg-black/60 px-2">
                                    <span class="flex h-2 w-3 flex-col overflow-hidden rounded-[1px]">
                                        <span class="h-1/2 bg-[#E7000B]"></span>
                                        <span class="h-1/2 bg-white"></span>
                                    </span>
                                    <span class="text-[9px] font-bold uppercase tracking-wide text-white">Proudly Indonesian</span>
                                </div>
                            </div>
                            <div class="p-4">
                                <h3 class="truncate text-[14px] font-semibold text-white">{{ $game->name }}</h3>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <span class="rounded border border-[#222224] bg-[#0F0F10] px-1.5 py-0.5 text-[10px] text-white/50">{{ $game->genre }}</span>
                                    @foreach ($game->tags->take(1) as $tag)
                                        <span class="rounded border border-[#222224] bg-[#0F0F10] px-1.5 py-0.5 text-[10px] text-white/50">{{ $tag->name }}</span>
                                    @endforeach
                                </div>
                                <div class="mt-3 flex items-center justify-between border-t border-[#222224] pt-3">
                                    <span class="text-[14px] font-bold text-white"><x-price :game="$game" /></span>
                                    <span class="flex h-[34px] w-[65px] items-center justify-center rounded-[14px] bg-[#1D4ED8] text-[12px] font-medium text-white shadow-[0_0_15px_rgba(29,78,216,0.25)] transition group-hover:shadow-[0_0_30px_rgba(29,78,216,0.55)] group-hover:brightness-110">Buy</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
                <div class="mt-6">{{ $games->links() }}</div>
            @endif
        </main>
    </div>
    <script>
        document.addEventListener('keydown', function (event) {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
                var input = document.getElementById('store-search');
                if (input) {
                    event.preventDefault();
                    input.focus();
                    input.select();
                }
            }
        });
    </script>
    <x-toasts />
</body>
</html>
