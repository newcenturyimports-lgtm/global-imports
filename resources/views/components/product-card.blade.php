@props(['product', 'brand' => null])

@php
    // Brands come from the DB now; cache the lookup so a grid of 80 cards
    // doesn't issue 80 queries when the caller didn't pass one in.
    $brand ??= \App\Models\Brand::remembered($product['brand']);

    $imgPath = 'images/products/'.$product['image'];
    $hasImg  = file_exists(public_path($imgPath));

    $line = [
        'slug'   => $product['slug'],
        'name'   => $product['name'],
        'brand'  => $brand['name'] ?? '',
        'weight' => $product['weight'] ?? '',
        'image'  => $hasImg ? asset($imgPath) : null,
        // Display only: checkout re-reads the price from the database.
        'cents'  => $product instanceof \App\Models\Product ? $product->priceCents() : null,
    ];
@endphp

<div class="card group h-full flex flex-col p-3 sm:p-4">

    <a href="{{ route('product.show', $product['slug']) }}" class="flex-1 flex flex-col">

        {{-- Product image / placeholder --}}
        <div class="relative aspect-[3/4] overflow-hidden rounded-lg bg-white flex items-center justify-center p-1.5 sm:p-2">
            @if($hasImg)
                <img src="{{ asset($imgPath) }}" alt="{{ $product['name'] }}"
                     class="max-w-full max-h-full object-contain group-hover:scale-105 transition-transform duration-500"
                     width="300" height="400" loading="lazy" decoding="async">
            @else
                <div class="text-center px-2">
                    <div class="font-script text-lg text-brand-green/70">{{ $brand['name'] ?? '' }}</div>
                    <div class="mt-1 font-display text-xs text-ink-soft">{{ $product['name'] }}</div>
                </div>
            @endif

            @if(!empty($product['badges']))
                <div class="absolute top-1.5 left-1.5 flex flex-col gap-1">
                    @foreach($product['badges'] as $badge)
                        <span class="ribbon text-[9px] px-1.5 py-0.5">{{ $badge }}</span>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="mt-2.5 flex-1 flex flex-col">
            <div class="text-[10px] font-semibold uppercase tracking-widest text-brand-green-dark truncate leading-4 h-4">{{ $brand['name'] ?? '' }}</div>
            <h3 class="mt-0.5 font-display text-sm leading-tight text-ink line-clamp-2 min-h-[2.5em]">{{ $product['name'] }}</h3>

            @if(!empty($product['price']))
                <div class="mt-1.5 flex items-baseline gap-1">
                    <span class="font-display text-base text-brand-red">${{ number_format($product['price'], 2) }}</span>
                </div>
            @else
                <div class="mt-1.5">
                    <span class="text-[11px] font-semibold text-ink-soft/70">Price on request</span>
                </div>
            @endif

            <div class="mt-auto pt-1.5 text-[10px] text-ink-soft/80 truncate">
                @if(!empty($product['weight']))
                    <span class="font-semibold text-ink-soft">{{ $product['weight'] }}</span>
                    <span class="opacity-40">·</span>
                @endif
                <span>{{ $product['origin'] }}</span>
            </div>
        </div>
    </a>

    {{-- Add to cart — sibling of the link, not nested inside it, so the
         click never has to fight the card's own navigation. Only priced
         products can be bought online; the rest can be asked about. --}}
    @if(! $line['cents'])
        <a href="{{ route('inquire', $product['slug']) }}"
           class="mt-2.5 w-full rounded-full py-2 text-center text-[11px] font-semibold uppercase tracking-wider ring-1 ring-sand text-ink-soft hover:text-brand-green hover:ring-brand-green/40">
            Ask about price
        </a>
    @else
    <button type="button"
            x-data="{ line: @js($line) }"
            @click="$store.quote.add(line)"
            class="mt-2.5 w-full rounded-full py-2 text-[11px] font-semibold uppercase tracking-wider transition-colors"
            :class="$store.quote.has(line.slug)
                ? 'bg-brand-green/10 text-brand-green-dark ring-1 ring-brand-green/30'
                : 'bg-brand-red text-white hover:bg-brand-red-dark'">
        <span x-show="!$store.quote.has(line.slug)">Add to cart</span>
        <span x-show="$store.quote.has(line.slug)" x-cloak>
            In cart (<span x-text="$store.quote.qtyOf(line.slug)"></span>)
        </span>
    </button>
    @endif
</div>
