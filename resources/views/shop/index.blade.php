@extends('layouts.app')

@section('title', 'Global Market — African, Caribbean & World Groceries in Overland Park, KS')

@section('content')

<section class="container-x pt-6 pb-24"
         x-data="shopFilters({ q: @js($filters['q'] ?? ''), brands: @js(array_filter([$filters['brand'] ?? null])), categories: @js(array_filter([$filters['category'] ?? null])), origins: @js(array_filter([$filters['origin'] ?? null])) })"
         x-effect="apply()">

    <h1 class="sr-only">Shop African, Caribbean, South American and European groceries</h1>

    {{-- Discovery band. The search is the first thing on the page and the
         category shortcuts drive the same filter state as the sidebar, so
         tapping one narrows the grid instantly instead of loading a page. --}}
    <div class="mb-8 rounded-3xl bg-white ring-1 ring-sand p-5 sm:p-7">

        <div class="relative max-w-2xl mx-auto">
            <svg class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-soft/50 pointer-events-none" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
            <input type="search" x-model="q"
                   placeholder="What are you looking for today?"
                   aria-label="Search products, brands or categories"
                   class="w-full rounded-full border-sand pl-12 pr-11 py-3.5 text-base placeholder:text-ink-soft/50 focus:border-brand-green focus:ring-4 focus:ring-brand-green/15">
            <button type="button" x-show="q.trim() !== ''" x-cloak @click="q = ''"
                    class="absolute right-4 top-1/2 -translate-y-1/2 text-ink-soft/60 hover:text-brand-red"
                    aria-label="Clear search">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="6" y1="6" x2="18" y2="18"/><line x1="6" y1="18" x2="18" y2="6"/></svg>
            </button>
        </div>

        {{-- One scrolling row on a phone; stacking seven pills vertically would
             push the products off the screen. Wraps normally from sm up. --}}
        <div class="mt-5 flex items-center gap-2 flex-nowrap overflow-x-auto no-scrollbar -mx-5 px-5
                    sm:flex-wrap sm:justify-center sm:overflow-visible sm:mx-0 sm:px-0">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-ink-soft/70 mr-1 hidden sm:inline">Browse</span>
            @foreach($categories as $c)
                <button type="button" @click="toggle('categories', '{{ $c['slug'] }}')"
                        :aria-pressed="categories.includes('{{ $c['slug'] }}')"
                        class="inline-flex shrink-0 items-center gap-2 rounded-full px-3.5 py-2 text-sm font-medium ring-1 transition-colors"
                        :class="categories.includes('{{ $c['slug'] }}')
                            ? 'bg-brand-green text-white ring-brand-green'
                            : 'bg-cream text-ink ring-sand hover:ring-brand-green/40 hover:text-brand-green-dark'">
                    <x-category-icon :name="$c['icon']" size="17" class="shrink-0"/>
                    {{ $c['name'] }}
                    <span class="text-xs tabular-nums opacity-60">{{ $c['product_count'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <div x-data="{ open: false }" class="flex flex-col lg:flex-row gap-8 items-start">

        {{-- Desktop sidebar --}}
        <aside class="hidden lg:block lg:w-64 shrink-0 sticky top-28 bg-white ring-1 ring-sand rounded-2xl p-5 max-h-[calc(100vh-8rem)] overflow-y-auto">
            <h2 class="font-display text-lg text-ink mb-4">Filters</h2>
            @include('shop.partials.filter-form')
        </aside>

        {{-- Left-edge filter handle. Phones only: on desktop the filters are
             already a permanent rail, so there is nothing to pull out. --}}
        <button type="button" @click="open = true" x-show="!open"
                class="lg:hidden fixed left-0 top-1/2 -translate-y-1/2 z-40 flex flex-col items-center gap-2
                       rounded-r-xl bg-brand-green text-white pl-2 pr-2.5 py-4 shadow-lg
                       ring-1 ring-black/10 active:bg-brand-green-dark"
                aria-label="Open filters">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
            <span class="[writing-mode:vertical-rl] rotate-180 text-[10px] font-semibold uppercase tracking-widest">Filters</span>
            <span x-show="hasFilters" x-cloak class="w-2 h-2 rounded-full bg-brand-gold"></span>
        </button>
        {{-- Mobile drawer --}}
        <div x-show="open" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-ink/50" x-transition.opacity @click="open = false"></div>
            <div class="absolute inset-y-0 left-0 w-80 max-w-[85%] bg-white p-6 overflow-y-auto shadow-xl"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="-translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="-translate-x-full">
                <div class="flex items-center justify-between mb-5">
                    <h2 class="font-display text-lg text-ink">Filters</h2>
                    <button @click="open = false" class="text-ink-soft" aria-label="Close filters">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="6" y1="6" x2="18" y2="18"/><line x1="6" y1="18" x2="18" y2="6"/></svg>
                    </button>
                </div>
                @include('shop.partials.filter-form')
                <button @click="open = false" class="btn-primary w-full mt-6 !px-4">
                    Show <span x-text="count"></span> products
                </button>
            </div>
        </div>

        {{-- Products --}}
        <div class="flex-1 min-w-0 w-full">

            {{-- Count + sort toolbar. Search now lives in the discovery band. --}}
            <div class="flex flex-wrap items-center gap-3 mb-4">
                <p class="flex-1 min-w-[8rem] text-sm text-ink-soft">
                    <span class="font-semibold text-ink" x-text="count"></span>
                    <span x-text="count === 1 ? 'product' : 'products'"></span>
                </p>

                <label class="shrink-0 flex items-center gap-2 text-sm">
                    <span class="text-ink-soft hidden sm:inline">Sort</span>
                    <select x-model="sort" class="rounded-full border-sand focus:border-brand-green focus:ring-brand-green/30 text-sm py-2 pl-3 pr-8">
                        <option value="best">Best match</option>
                        <option value="name">Name A–Z</option>
                        <option value="price-asc">Price: low to high</option>
                        <option value="price-desc">Price: high to low</option>
                        <option value="newest">Newest arrivals</option>
                    </select>
                </label>
            </div>

            {{-- Applied filters --}}
            <div x-show="hasFilters" x-cloak class="flex flex-wrap items-center gap-2 mb-4">
                <template x-if="q.trim()">
                    <button @click="remove('q')" class="inline-flex items-center gap-1.5 rounded-full bg-cream ring-1 ring-sand px-3 py-1 text-xs hover:ring-brand-red/40">
                        <span x-text="'“' + q.trim() + '”'"></span>
                        <span class="text-ink-soft">&times;</span>
                    </button>
                </template>
                <template x-for="slug in categories" :key="'c-'+slug">
                    <button @click="remove('categories', slug)" class="inline-flex items-center gap-1.5 rounded-full bg-cream ring-1 ring-sand px-3 py-1 text-xs hover:ring-brand-red/40">
                        <span x-text="@js($categories->pluck('name','slug'))[slug] ?? slug"></span>
                        <span class="text-ink-soft">&times;</span>
                    </button>
                </template>
                <template x-for="slug in brands" :key="'b-'+slug">
                    <button @click="remove('brands', slug)" class="inline-flex items-center gap-1.5 rounded-full bg-cream ring-1 ring-sand px-3 py-1 text-xs hover:ring-brand-red/40">
                        <span x-text="@js($brands->pluck('name','slug'))[slug] ?? slug"></span>
                        <span class="text-ink-soft">&times;</span>
                    </button>
                </template>
                <template x-for="name in origins" :key="'o-'+name">
                    <button @click="remove('origins', name)" class="inline-flex items-center gap-1.5 rounded-full bg-cream ring-1 ring-sand px-3 py-1 text-xs hover:ring-brand-red/40">
                        <span x-text="name"></span>
                        <span class="text-ink-soft">&times;</span>
                    </button>
                </template>
                <button @click="clearAll()" class="text-xs font-semibold text-brand-red hover:underline ml-1">Clear all</button>
            </div>

            {{-- Empty state --}}
            <div x-show="count === 0" x-cloak class="text-center py-24">
                <p class="font-display text-2xl text-ink">No products match those filters.</p>
                <button @click="clearAll()" class="mt-4 link-underline text-brand-green">Clear filters</button>
            </div>

            <div x-ref="grid" class="flex flex-wrap justify-center gap-3 sm:gap-4">
                @foreach($products as $product)
                    @php $brand = $brands->firstWhere('slug', $product['brand']); @endphp
                    <div data-product
                         data-id="{{ $product['id'] }}"
                         data-name="{{ $product['name'] }}"
                         data-short="{{ $product['short'] }}"
                         data-brand="{{ $product['brand'] }}"
                         data-brand-name="{{ $brand['name'] ?? '' }}"
                         data-category="{{ $product['category'] }}"
                         data-origin="{{ $product['origin'] }}"
                         data-price="{{ $product['price'] }}"
                         class="w-[calc(50%_-_0.375rem)] sm:w-[calc(33.333%_-_0.667rem)] md:w-[calc(25%_-_0.75rem)]">
                        <x-product-card :product="$product" :brand="$brand"/>
                    </div>
                @endforeach
            </div>

            {{-- Load more. Every product is already in the page for filtering
                 to stay instant, so this reveals rows rather than fetching. --}}
            <div x-show="count > shown" x-cloak class="mt-10 text-center">
                <p class="text-sm text-ink-soft">
                    Showing <span class="font-semibold text-ink" x-text="shown"></span>
                    of <span x-text="count"></span>
                </p>
                <button type="button" @click="loadMore()" class="btn-secondary mt-3 inline-flex">
                    Load more
                </button>
            </div>
        </div>
    </div>
</section>

@endsection
