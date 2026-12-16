@extends('layouts.app')

@section('title', $product['name'] . ' — Global Market')
@section('meta_description', $product['short'] ?? '')
@section('og_type', 'product')
@if($product->imageUrl())
    @section('og_image', $product->imageUrl())
@endif

@push('head')
    {{-- Built from the same record the page shows. No stock or rating is
         claimed because the site doesn't track either. --}}
    <x-json-ld :data="array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'description' => $product->long ?? $product->short,
        'image' => $product->imageUrl(),
        'sku' => $product->slug,
        'brand' => ['@type' => 'Brand', 'name' => $brand['name'] ?? ''],
        'category' => $category['name'] ?? null,
        'countryOfOrigin' => $product->origin,
        'weight' => $product->weight,
        'url' => route('product.show', $product->slug),
        'offers' => $product->priceCents() ? [
            '@type' => 'Offer',
            'price' => number_format($product->priceCents() / 100, 2, '.', ''),
            'priceCurrency' => 'USD',
            'url' => route('product.show', $product->slug),
            'seller' => ['@id' => route('home').'#store', '@type' => 'GroceryStore', 'name' => 'Global Market'],
        ] : null,
    ])" />
    <x-json-ld :data="[
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $category['name'], 'item' => route('shop.category', $category['slug'])],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $product->name],
        ],
    ]" />
@endpush

@section('content')

<section class="container-x pt-8 pb-4 overflow-x-auto">
    <nav class="text-xs uppercase tracking-widest text-ink-soft whitespace-nowrap">
        <a href="{{ route('home') }}" class="hover:text-brand-green">Home</a>
        <span class="mx-2">/</span>
        <a href="{{ route('home') }}" class="hover:text-brand-green">Shop</a>
        <span class="mx-2">/</span>
        <a href="{{ route('shop.category', $category['slug']) }}" class="hover:text-brand-green">{{ $category['name'] }}</a>
        <span class="mx-2">/</span>
        <span class="text-ink">{{ $product['name'] }}</span>
    </nav>
</section>

<section class="container-x py-10 lg:py-16 grid lg:grid-cols-2 gap-10 lg:gap-16">
    {{-- Gallery --}}
    <div class="lg:sticky lg:top-32 self-start">
        <div class="aspect-square rounded-3xl bg-white ring-1 ring-sand p-6 lg:p-10 flex items-center justify-center overflow-hidden">
            @if(file_exists(public_path('images/products/'.$product['image'])))
                <img src="{{ asset('images/products/'.$product['image']) }}" alt="{{ $product['name'] }}"
                     class="max-w-full max-h-full object-contain">
            @else
                <div class="text-center">
                    <div class="font-script text-5xl text-brand-green">{{ $brand['name'] ?? '' }}</div>
                    <div class="mt-3 font-display text-2xl text-ink-soft">{{ $product['name'] }}</div>
                    <div class="mt-6 text-xs text-ink-soft/60">Drop photo at<br><code>public/images/products/{{ $product['image'] }}</code></div>
                </div>
            @endif
        </div>

        @if(!empty($product['badges']))
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach($product['badges'] as $badge)
                    <span class="ribbon">{{ $badge }}</span>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Details --}}
    <div>
        <div class="text-sm font-semibold uppercase tracking-widest text-brand-green-dark">
            <a href="{{ route('shop.brand', $brand['slug']) }}" class="link-underline">{{ $brand['name'] }}</a>
        </div>
        <h1 class="mt-2 font-display text-3xl sm:text-4xl lg:text-5xl text-ink text-balance break-words">{{ $product['name'] }}</h1>

        <p class="mt-4 text-base sm:text-lg text-ink-soft">{{ $product['short'] ?? '' }}</p>

        @if(!empty($product['price']))
            <div class="mt-5 flex items-baseline gap-2">
                <span class="font-display text-3xl text-brand-red">${{ number_format($product['price'], 2) }}</span>
            </div>
        @endif

        <dl class="mt-8 divide-y divide-sand border-t border-sand text-sm">
            @if(!empty($product['weight']))
                <div class="flex flex-col sm:flex-row sm:items-baseline gap-1 sm:gap-4 py-3">
                    <dt class="text-ink-soft uppercase text-xs tracking-widest sm:w-28 sm:shrink-0">Weight</dt>
                    <dd class="font-semibold break-words">{{ $product['weight'] }}</dd>
                </div>
            @endif
            <div class="flex flex-col sm:flex-row sm:items-baseline gap-1 sm:gap-4 py-3">
                <dt class="text-ink-soft uppercase text-xs tracking-widest sm:w-28 sm:shrink-0">Origin</dt>
                <dd class="font-semibold break-words">{{ $product['origin'] }}</dd>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-baseline gap-1 sm:gap-4 py-3">
                <dt class="text-ink-soft uppercase text-xs tracking-widest sm:w-28 sm:shrink-0">Brand</dt>
                <dd class="font-semibold break-words">{{ $brand['name'] }}</dd>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-baseline gap-1 sm:gap-4 py-3">
                <dt class="text-ink-soft uppercase text-xs tracking-widest sm:w-28 sm:shrink-0">Category</dt>
                <dd class="font-semibold break-words">{{ $category['name'] }}</dd>
            </div>
        </dl>

        <div class="mt-8 prose prose-sm max-w-none text-ink-soft">
            <p>{{ $product['long'] ?? $product['short'] ?? '' }}</p>
        </div>

        @php
            $line = [
                'slug'   => $product['slug'],
                'name'   => $product['name'],
                'brand'  => $brand['name'] ?? '',
                'weight' => $product['weight'] ?? '',
                'image'  => file_exists(public_path('images/products/'.$product['image'])) ? asset('images/products/'.$product['image']) : null,
                // Display only: checkout re-reads the price from the database.
                'cents'  => $product instanceof \App\Models\Product ? $product->priceCents() : null,
            ];
        @endphp

        <div class="mt-10 flex flex-wrap gap-3" x-data="{ line: @js($line) }">
            <button type="button" @click="$store.quote.add(line); $store.quote.open = true" class="btn-primary">
                <span x-show="!$store.quote.has(line.slug)">Add to cart</span>
                <span x-show="$store.quote.has(line.slug)" x-cloak>Add another (<span x-text="$store.quote.qtyOf(line.slug)"></span> in cart)</span>
            </button>
            <form method="POST" action="{{ route('whatsapp.order') }}" target="_blank">
                @csrf
                <input type="hidden" name="items" value="{{ json_encode([['slug' => $product['slug'], 'qty' => 1]]) }}">
                <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-[#25D366] hover:bg-[#1ebe5b] text-white font-semibold px-6 py-3">
                    <x-whatsapp-icon :size="18" /> Order on WhatsApp
                </button>
            </form>
            <a href="{{ route('inquire', $product['slug']) }}" class="btn-ghost">Request a quote</a>
            <a href="tel:+19132279959" class="btn-ghost">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M6.6 10.8a15.1 15.1 0 006.6 6.6l2.2-2.2a1 1 0 011-.25 11.4 11.4 0 003.6.57 1 1 0 011 1V20a1 1 0 01-1 1A17 17 0 013 4a1 1 0 011-1h3.5a1 1 0 011 1c0 1.24.2 2.45.57 3.6a1 1 0 01-.25 1z"/></svg>
                Call the store
            </a>
        </div>

        @php($cookWith = \App\Support\Cookbook::usingProduct($product->slug))
        @if($cookWith->isNotEmpty())
            <div class="mt-8 rounded-2xl bg-white ring-1 ring-sand p-5">
                <h2 class="font-display text-lg text-ink">Cook with this</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach($cookWith->take(4) as $r)
                        <li>
                            <a href="{{ route('recipes.show', $r['slug']) }}" class="font-semibold text-brand-green hover:underline">{{ $r['name'] }}</a>
                            <span class="text-ink-soft"> — {{ $r['summary'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mt-8 p-4 rounded-2xl bg-cream ring-1 ring-sand text-xs text-ink-soft">
            <strong class="text-ink">In-store today at Global Market.</strong> 9930 W 87th St, Overland Park.
            Prefer to stock this in your shop? <a href="{{ route('wholesale') }}" class="link-underline text-brand-green">Wholesale inquiries →</a>
        </div>
    </div>
</section>

{{-- Related --}}
@if($related->isNotEmpty())
<section class="container-x pb-24">
    <div class="kente-divider mb-12 rounded-full"></div>
    <h2 class="font-display text-3xl text-ink mb-6">More from {{ $category['name'] }}</h2>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
        @foreach($related as $r)
            <x-product-card :product="$r"/>
        @endforeach
    </div>
</section>
@endif

@endsection
