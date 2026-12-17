@extends('layouts.app')

@php
    $mapUrl = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode('Global Market, '.config('store.address'));
    $faqs = [
        ['Where is Global Market?', 'Global Market is at '.config('store.address').', on West 87th Street in Overland Park, Johnson County, in the Kansas City metro area.'],
        ['What are your opening hours?', 'We are open '.config('store.hours').'.'],
        ['Can I order online and pick up in store?', 'Yes. Add items to your cart on this website, pay securely by card, and we will email you when your order is ready to collect. Or choose delivery and an Uber courier brings it to you.'],
        ['Do you deliver?', 'Yes, around the Kansas City area. Choose "Deliver it to me" at checkout and an Uber courier brings your order from our shop, usually the same day. Enter your address to see the delivery price before you pay.'],
        ['Do you sell wholesale to shops and restaurants?', 'Yes. Global Market is run by New Century Imports Inc., an importer and distributor since 2005. Use our wholesale page to ask for a trade quote.'],
    ];
@endphp

@section('title', 'African & Caribbean Grocery Store in Overland Park, KS — Global Market')
@section('meta_description', 'Global Market is an African, Caribbean and international grocery store at 9926 W 87th Street, Overland Park, KS 66212. Open Monday–Saturday 10 am–8 pm. Order online for pickup.')

@push('head')
    @include('seo.store-schema')
    <x-json-ld :data="[
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
    ]" />
@endpush

@section('content')

<section class="bg-grain">
    <div class="container-x py-12 lg:py-16">
        <span class="pill">Visit us</span>
        <h1 class="mt-5 font-display text-3xl sm:text-4xl lg:text-5xl text-ink text-balance">
            African &amp; Caribbean grocery store in <em class="text-brand-red font-script not-italic">Overland Park</em>, Kansas
        </h1>
        <p class="mt-5 max-w-3xl text-base sm:text-lg text-ink">
            Global Market is an African, Caribbean and international grocery store at
            <strong>{{ config('store.address') }}</strong>, open {{ config('store.hours') }}.
            It is run by New Century Imports Inc., a family-owned importer and distributor that has supplied
            African and Caribbean foods across the U.S. since 2005. Shop in store, or order online and pick up.
        </p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ $mapUrl }}" target="_blank" rel="noopener" class="btn-primary">Get directions</a>
            <a href="tel:+19132279959" class="btn-ghost">Call {{ config('store.phone') }}</a>
            <a href="{{ route('home') }}" class="btn-ghost">Shop online</a>
        </div>
    </div>
</section>

<div class="container-x py-12 grid lg:grid-cols-12 gap-10">
    <div class="lg:col-span-8 space-y-12">
        <section>
            <h2 class="font-display text-2xl sm:text-3xl text-ink">What we sell</h2>
            <p class="mt-3 text-ink-soft leading-relaxed">
                Staples for West African, East African, Caribbean and Latin American cooking: fufu, banku and kokonte flours,
                gari, palm oil and palm nut cream, ogbono, crayfish and pepper soup spice, jollof seasoning, Kenyan tea,
                ugali and uji flour, Jamaican jerk seasoning, ackee, malt drinks and more.
            </p>
            <ul class="mt-5 grid sm:grid-cols-2 gap-3">
                @foreach($categories as $category)
                    <li>
                        <a href="{{ route('shop.category', $category->slug) }}" class="flex items-center justify-between rounded-2xl bg-white ring-1 ring-sand px-4 py-3 hover:ring-brand-green/40">
                            <span class="font-semibold text-ink">{{ $category->name }}</span>
                            <span class="text-xs text-ink-soft">{{ $category->products_count }} products</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        <section>
            <h2 class="font-display text-2xl sm:text-3xl text-ink">Three ways to shop</h2>
            <ol class="mt-4 space-y-4">
                <li><strong class="text-ink">In store.</strong> <span class="text-ink-soft">Come to {{ config('store.address') }}, {{ config('store.hours') }}.</span></li>
                <li><strong class="text-ink">Online for pickup.</strong> <span class="text-ink-soft">Add items to your cart, pay by card, and collect when we email you that it's ready. See <a href="{{ route('policies.pickup') }}" class="text-brand-green hover:underline">pickup details</a>.</span></li>
                <li><strong class="text-ink">Online for delivery.</strong> <span class="text-ink-soft">Choose "Deliver it to me" at checkout and an Uber courier brings your order from the shop, usually the same day.</span></li>
            </ol>
        </section>

        <section>
            <h2 class="font-display text-2xl sm:text-3xl text-ink">Not sure what to cook?</h2>
            <p class="mt-3 text-ink-soft">Our <a href="{{ route('recipes.index') }}" class="text-brand-green font-semibold hover:underline">recipes</a> show how to make
                <a href="{{ route('recipes.show', 'jollof-rice') }}" class="text-brand-green hover:underline">jollof rice</a>,
                <a href="{{ route('recipes.show', 'fufu') }}" class="text-brand-green hover:underline">fufu</a>,
                <a href="{{ route('recipes.show', 'ugali') }}" class="text-brand-green hover:underline">ugali</a>,
                <a href="{{ route('recipes.show', 'jerk-chicken') }}" class="text-brand-green hover:underline">jerk chicken</a> and more, with every ingredient linked.
                New to these foods? Start with the <a href="{{ route('guides.show', 'african-pantry-glossary') }}" class="text-brand-green hover:underline">pantry glossary</a>.</p>
        </section>

        <section>
            <h2 class="font-display text-2xl sm:text-3xl text-ink">Questions people ask</h2>
            <div class="mt-4 space-y-5">
                @foreach($faqs as [$q, $a])
                    <div>
                        <h3 class="font-semibold text-ink">{{ $q }}</h3>
                        <p class="mt-1 leading-relaxed text-ink-soft">{{ $a }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <aside class="lg:col-span-4 lg:sticky lg:top-32 self-start rounded-3xl bg-white ring-1 ring-sand p-6 text-sm space-y-4">
        <div>
            <h2 class="font-display text-lg text-ink">Global Market</h2>
            <address class="not-italic text-ink-soft mt-1">9926 W 87th Street<br>Overland Park, KS 66212</address>
        </div>
        <div><span class="font-semibold text-ink">Hours</span><br><span class="text-ink-soft">{{ config('store.hours') }}</span></div>
        <div><span class="font-semibold text-ink">Phone</span><br><a href="tel:+19132279959" class="text-brand-green hover:underline">{{ config('store.phone') }}</a></div>
        <div><span class="font-semibold text-ink">Email</span><br><a href="mailto:{{ config('store.email') }}" class="text-brand-green hover:underline break-all">{{ config('store.email') }}</a></div>
        <a href="{{ $mapUrl }}" target="_blank" rel="noopener" class="btn-primary w-full">Open in Google Maps</a>
    </aside>
</div>

@endsection
