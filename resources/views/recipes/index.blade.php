@extends('layouts.app')

@php
    use App\Support\Cookbook;

    // Each region opens like a chapter: a few lines in our own words, then
    // one dish up front and the rest set out like a menu.
    $chapters = [
        'West Africa' => [
            'title' => 'West Africa',
            'intro' => 'This is where most of our shelf space goes. Jollof for parties, soup and fufu on Sundays, gari when you\'re in a hurry. New to it? Start with jollof. Grew up on it? You already know what you came for.',
        ],
        'East Africa' => [
            'title' => 'East Africa',
            'intro' => 'Kenyan food doesn\'t try to impress you. Ugali, a stew, some greens, and a cup of chai after. Simple, filling, and for a lot of people we know, it tastes like home.',
        ],
        'Caribbean' => [
            'title' => 'Africa in the Caribbean',
            'intro' => 'Plenty of Caribbean cooking started in West Africa, ackee included. It crossed the ocean, picked up allspice and scotch bonnet, and came out hotter.',
        ],
    ];
    $hero = Cookbook::photo('jollof-rice');
@endphp

@section('title', 'African Food Discovery: Jollof, Fufu, Banku, Ugali & More — Global Market')
@section('meta_description', 'Discover African food: what jollof rice, fufu, banku, eba, ogbono soup, ugali and pilau are, and how to cook them at home with ingredients from Global Market in Overland Park, KS.')
@if($hero)
    @section('og_image', $hero['url'])
@endif

@push('head')
    <x-json-ld :data="[
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => 'African Food Discovery',
        'itemListElement' => $regions->flatten(1)->values()->map(fn ($r, $i) => [
            '@type' => 'ListItem', 'position' => $i + 1, 'url' => route('recipes.show', $r['slug']), 'name' => $r['name'],
        ])->all(),
    ]" />
@endpush

@section('content')

<section class="container-x pt-10 lg:pt-14">
    <h1 class="text-4xl sm:text-5xl text-ink">African Food Discovery</h1>
    <p class="mt-3 max-w-2xl text-ink-soft">What each dish is, and how to cook it with what's on our shelves.</p>
</section>

@foreach($regions as $key => $dishes)
    @php($chapter = $chapters[$key])
    {{-- Lead with the first dish that has a photo. --}}
    @php($feature = $dishes->first(fn ($d) => Cookbook::photo($d['slug'])) ?? $dishes->first())
    @php($featurePhoto = Cookbook::photo($feature['slug']))

    <section id="{{ \Illuminate\Support\Str::slug($chapter['title']) }}" class="container-x py-14 lg:py-20 {{ $loop->even ? 'bg-white/60' : '' }}">
        <header class="max-w-3xl">
            <h2 class="text-4xl sm:text-5xl text-ink">{{ $chapter['title'] }}</h2>
            <p class="mt-4 text-lg leading-relaxed text-ink-soft">{{ $chapter['intro'] }}</p>
        </header>

        {{-- One dish told properly --}}
        <article class="mt-8 grid sm:grid-cols-[14rem_1fr] md:grid-cols-[16rem_1fr] gap-6 items-start">
            @if($featurePhoto)
                <a href="{{ route('recipes.show', $feature['slug']) }}" class="block overflow-hidden rounded-xl">
                    <img src="{{ $featurePhoto['url'] }}" alt="{{ $feature['name'] }}" width="{{ $featurePhoto['width'] }}" height="{{ $featurePhoto['height'] }}"
                         loading="lazy" class="w-full aspect-[4/3] object-cover">
                </a>
            @endif
            <div>
                <h3 class="text-2xl text-ink">
                    <a href="{{ route('recipes.show', $feature['slug']) }}" class="hover:text-brand-green">{{ $feature['name'] }}</a>
                </h3>
                <p class="mt-1 text-sm italic text-ink-soft">{{ $feature['cuisine'] }}</p>
                <p class="mt-3 leading-relaxed text-ink">{{ $feature['note'] ?? $feature['summary'] }}</p>
                <a href="{{ route('recipes.show', $feature['slug']) }}" class="mt-3 inline-block font-semibold text-brand-red underline decoration-2 underline-offset-4 hover:text-brand-red-dark">
                    How to make {{ Cookbook::term($feature) }}
                </a>
            </div>
        </article>

        {{-- The rest, set out like a menu --}}
        <ul class="mt-12 grid md:grid-cols-2 gap-x-12">
            @foreach($dishes->reject(fn ($d) => $d['slug'] === $feature['slug']) as $dish)
                @php($photo = Cookbook::photo($dish['slug']))
                <li class="border-t border-ink/15">
                    <a href="{{ route('recipes.show', $dish['slug']) }}" class="group flex gap-4 py-5">
                        @if($photo)
                            <img src="{{ $photo['url'] }}" alt="{{ $dish['name'] }}" width="96" height="96" loading="lazy"
                                 class="w-20 h-20 sm:w-24 sm:h-24 shrink-0 rounded-full object-cover">
                        @endif
                        <span class="min-w-0 flex-1">
                            <span class="flex items-baseline gap-3">
                                <span class="font-display text-xl text-ink group-hover:text-brand-green">{{ $dish['name'] }}</span>
                                <span class="flex-1 border-b border-dotted border-ink/30 translate-y-[-4px]"></span>
                                <span class="text-sm text-ink-soft whitespace-nowrap">{{ $dish['prep'] + $dish['cook'] }} min</span>
                            </span>
                            <span class="mt-1 block text-sm text-ink-soft leading-relaxed">{{ $dish['summary'] }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endforeach

<div class="kente-divider"></div>

{{-- Plain-spoken pointers instead of another grid --}}
<section class="container-x py-16 lg:py-20">
    <div class="max-w-3xl">
        <h2 class="text-4xl text-ink">Before you shop</h2>
        <p class="mt-5 text-lg leading-relaxed text-ink-soft">
            Not sure what gari, ogbono or iru actually are? Our
            <a href="{{ route('guides.show', 'african-pantry-glossary') }}" class="text-brand-green font-semibold underline underline-offset-4">pantry glossary</a>
            explains about thirty ingredients in plain English. Standing in front of six kinds of fufu flour?
            Read <a href="{{ route('guides.show', 'fufu-flour-guide') }}" class="text-brand-green font-semibold underline underline-offset-4">cocoyam vs plantain vs cassava</a> first.
        </p>
        <p class="mt-4 text-lg leading-relaxed text-ink-soft">
            Or just come in. We're at <a href="{{ route('visit') }}" class="text-brand-green font-semibold underline underline-offset-4">9926 W 87th Street, Overland Park</a>,
            Monday to Saturday, and we're happy to talk you through it.
        </p>
    </div>
</section>

@endsection
