{{-- Facets. State lives in the shopFilters() Alpine component on the page. --}}

<div class="space-y-6">

    {{-- Categories --}}
    <div>
        <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-soft mb-2.5">Category</h3>
        <div class="space-y-1.5">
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
    <div class="border-t border-sand pt-5">
        <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-soft mb-2.5">Brand</h3>
        <input type="search" x-model="brandQuery" placeholder="Find a brand…"
               class="w-full rounded-lg border-sand focus:border-brand-green focus:ring-brand-green/30 text-sm mb-2.5">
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

    {{-- Origin --}}
    <div class="border-t border-sand pt-5">
        <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-soft mb-2.5">Country of origin</h3>
        <div class="space-y-1.5">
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

    <div class="border-t border-sand pt-4" x-show="hasFilters" x-cloak>
        <button type="button" @click="clearAll()" class="text-sm font-semibold text-brand-red hover:underline">
            Clear all filters
        </button>
    </div>

</div>
