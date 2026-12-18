@extends('layouts.app')

@php
    use App\Support\Cookbook;

    // Region headings only. Visitors come for the dishes, so they start
    // right under the title instead of after paragraphs of introduction.
    $titles = ['West Africa' => 'West Africa', 'East Africa' => 'East Africa', 'Caribbean' => 'Africa in the Caribbean'];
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

<section class="container-x pt-8 pb-2">
    <h1 class="text-3xl sm:text-4xl text-ink">African Food Discovery</h1>
    <p class="mt-1 text-ink-soft">What each dish is, and how to cook it with what's on our shelves.</p>
    <nav class="mt-4 flex flex-wrap gap-2 text-sm" aria-label="Regions">
        @foreach($regions as $key => $dishes)
            <a href="#{{ \Illuminate\Support\Str::slug($titles[$key]) }}" class="rounded-full bg-white ring-1 ring-sand px-3 py-1.5 text-ink hover:ring-brand-green">
                {{ $titles[$key] }} <span class="text-ink-soft">{{ $dishes->count() }}</span>
            </a>
        @endforeach
    </nav>
</section>

@foreach($regions as $key => $dishes)
    <section id="{{ \Illuminate\Support\Str::slug($titles[$key]) }}" class="container-x pt-6 pb-8 scroll-mt-28">
        <h2 class="text-2xl text-ink">{{ $titles[$key] }}</h2>

        <ul class="mt-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
            @foreach($dishes as $dish)
                @php($photo = Cookbook::photo($dish['slug']))
                <li>
                    <a href="{{ route('recipes.show', $dish['slug']) }}" class="group block h-full rounded-2xl bg-white ring-1 ring-sand overflow-hidden hover:ring-brand-green/50">
                        @if($photo)
                            <img src="{{ $photo['url'] }}" alt="{{ $dish['name'] }}" width="{{ $photo['width'] }}" height="{{ $photo['height'] }}"
                                 @if(! $loop->parent->first || $loop->index > 3) loading="lazy" @endif
                                 class="w-full aspect-[4/3] object-cover">
                        @else
                            <div class="w-full aspect-[4/3] bg-cream flex items-center justify-center">
                                <span class="font-script text-4xl text-brand-green">{{ mb_substr($dish['name'], 0, 1) }}</span>
                            </div>
                        @endif
                        <div class="p-3 sm:p-4">
                            <div class="flex items-baseline justify-between gap-2">
                                <h3 class="font-display text-lg leading-tight text-ink group-hover:text-brand-green">{{ $dish['name'] }}</h3>
                                <span class="shrink-0 text-xs text-ink-soft">{{ $dish['prep'] + $dish['cook'] }} min</span>
                            </div>
                            <p class="mt-1 text-sm text-ink-soft leading-snug line-clamp-2">{{ $dish['summary'] }}</p>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endforeach

<div class="kente-divider"></div>

{{-- Plain-spoken pointers instead of another grid --}}
<section class="container-x py-10">
    <div class="max-w-3xl">
        <h2 class="text-2xl text-ink">Before you shop</h2>
        <p class="mt-3 leading-relaxed text-ink-soft">
            Not sure what gari, ogbono or iru actually are? Our
            <a href="{{ route('guides.show', 'african-pantry-glossary') }}" class="text-brand-green font-semibold underline underline-offset-4">pantry glossary</a>
            explains about thirty ingredients in plain English. Standing in front of six kinds of fufu flour?
            Read <a href="{{ route('guides.show', 'fufu-flour-guide') }}" class="text-brand-green font-semibold underline underline-offset-4">cocoyam vs plantain vs cassava</a> first.
        </p>
        <p class="mt-3 leading-relaxed text-ink-soft">
            Or just come in. We're at <a href="{{ route('visit') }}" class="text-brand-green font-semibold underline underline-offset-4">9926 W 87th Street, Overland Park</a>,
            Monday to Saturday, and we're happy to talk you through it.
        </p>
    </div>
</section>

@endsection
