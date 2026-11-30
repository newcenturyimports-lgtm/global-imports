{{-- Facets. State lives in the shopFilters() Alpine component on the page. --}}

<div class="space-y-6">

    {{-- Each section keeps its own open state. The partial is included twice
         (desktop rail and mobile drawer), so the state must not be shared. --}}

    {{-- Categories --}}
    <div x-data="{ open: true }">
        <button type="button" @click="open = !open" :aria-expanded="open"
                class="w-full flex items-center justify-between gap-2 text-left">
            <span class="text-xs font-semibold uppercase tracking-wider text-ink-soft">Category</span>
            <svg class="shrink-0 text-ink-soft/60 transition-transform duration-200" :class="open ? 'rotate-180' : ''" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
        </button>
        <div class="space-y-1.5 mt-2.5" x-show="open" x-collapse>
            @foreach($categories as $c)
                <label class="flex items-center gap-2.5 text-sm cursor-pointer group">
                    <input type="checkbox" value="{{ $c['slug'] }}" x-model="categories"
                           class="rounded border-sand text-brand-green focus:ring-brand-green/40 shrink-0">
                    <span class="flex-1 group-hover:text-brand-green transition-colors">{{ $c['name'] }}</span>
                    <span class="text-xs text-ink-soft/60 tabular-nums">{{ $c['product_count'] }}</span>
                </label>
            @endforeach
        </div>
    </div>

    {{-- Brands --}}
    <div class="border-t border-sand pt-5" x-data="{ open: true }">
        <button type="button" @click="open = !open" :aria-expanded="open"
                class="w-full flex items-center justify-between gap-2 text-left">
            <span class="text-xs font-semibold uppercase tracking-wider text-ink-soft">Brand</span>
                    <span x-show="brands.length" x-cloak class="ml-auto mr-1 rounded-full bg-brand-green/10 text-brand-green-dark text-[10px] font-semibold px-2 py-0.5 tabular-nums" x-text="brands.length"></span>
            <svg class="shrink-0 text-ink-soft/60 transition-transform duration-200" :class="open ? 'rotate-180' : ''" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
        </button>
        <div x-show="open" x-collapse>
        <input type="search" x-model="brandQuery" placeholder="Find a brand…"
               class="w-full rounded-lg border-sand focus:border-brand-green focus:ring-brand-green/30 text-sm mb-2.5 mt-2.5">
        <div class="space-y-1.5">
            @foreach($brands as $i => $b)
                <label class="flex items-center gap-2.5 text-sm cursor-pointer group"
                       x-show="(showAllBrands || {{ $i }} < 10 || brands.includes('{{ $b['slug'] }}'))
                               && '{{ Str::lower(addslashes($b['name'])) }}'.includes(brandQuery.trim().toLowerCase())">
                    <input type="checkbox" value="{{ $b['slug'] }}" x-model="brands"
                           class="rounded border-sand text-brand-green focus:ring-brand-green/40 shrink-0">
                    <span class="flex-1 group-hover:text-brand-green transition-colors">{{ $b['name'] }}</span>
                    <span class="text-xs text-ink-soft/60 tabular-nums">{{ $b['product_count'] }}</span>
                </label>
            @endforeach
        </div>
        @if($brands->count() > 10)
            <button type="button" @click="showAllBrands = !showAllBrands"
                    x-show="brandQuery.trim() === ''"
                    class="mt-2 text-xs font-semibold text-brand-green hover:underline">
                <span x-text="showAllBrands ? 'Show fewer' : 'Show all {{ $brands->count() }} brands'"></span>
            </button>
        @endif
        </div>
    </div>

    {{-- Origin --}}
    <div class="border-t border-sand pt-5" x-data="{ open: false }">
        <button type="button" @click="open = !open" :aria-expanded="open"
                class="w-full flex items-center justify-between gap-2 text-left">
            <span class="text-xs font-semibold uppercase tracking-wider text-ink-soft">Country of origin</span>
                    <span x-show="origins.length" x-cloak class="ml-auto mr-1 rounded-full bg-brand-green/10 text-brand-green-dark text-[10px] font-semibold px-2 py-0.5 tabular-nums" x-text="origins.length"></span>
            <svg class="shrink-0 text-ink-soft/60 transition-transform duration-200" :class="open ? 'rotate-180' : ''" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
        </button>
        <div x-show="open" x-collapse>
        <div class="space-y-1.5 mt-2.5">
            @foreach($origins as $i => $o)
                <label class="flex items-center gap-2.5 text-sm cursor-pointer group"
                       x-show="showAllOrigins || {{ $i }} < 8 || origins.includes('{{ addslashes($o['name']) }}')">
                    <input type="checkbox" value="{{ $o['name'] }}" x-model="origins"
                           class="rounded border-sand text-brand-green focus:ring-brand-green/40 shrink-0">
                    <span class="flex-1 group-hover:text-brand-green transition-colors">{{ $o['name'] }}</span>
                    <span class="text-xs text-ink-soft/60 tabular-nums">{{ $o['product_count'] }}</span>
                </label>
            @endforeach
        </div>
        @if($origins->count() > 8)
            <button type="button" @click="showAllOrigins = !showAllOrigins"
                    class="mt-2 text-xs font-semibold text-brand-green hover:underline">
                <span x-text="showAllOrigins ? 'Show fewer' : 'Show all {{ $origins->count() }} countries'"></span>
            </button>
        @endif
        </div>
    </div>

    <div class="border-t border-sand pt-4" x-show="hasFilters" x-cloak>
        <button type="button" @click="clearAll()" class="text-sm font-semibold text-brand-red hover:underline">
            Clear all filters
        </button>
    </div>

</div>
