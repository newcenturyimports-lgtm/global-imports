@extends('layouts.app')

@php
    use App\Support\Cookbook;

    $total = $recipe['prep'] + $recipe['cook'];
    $primary = Cookbook::primarySlugs($recipe, $products);
    $url = route('recipes.show', $recipe['slug']);
    $term = Cookbook::term($recipe);
    $title = 'What is '.$term.'? How to make it — Global Market';
    $photo = Cookbook::photo($recipe['slug']);
    $ready = $total >= 60 ? intdiv($total, 60).' hr'.($total % 60 ? ' '.($total % 60).' min' : '') : $total.' min';
@endphp

@section('title', $title)
@section('meta_description', \Illuminate\Support\Str::limit($recipe['answer'], 155))
@section('og_type', 'article')
@if($img = $photo['url'] ?? $products->first()?->imageUrl())
    @section('og_image', $img)
@endif

@push('head')
    {{-- Mirrors what the page shows, line for line. No ratings, no photo of
         the dish (we don't have one yet), so no claims we can't back up. --}}
    <x-json-ld :data="array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Recipe',
        'name' => $recipe['name'],
        'description' => $recipe['answer'],
        'image' => $photo['url'] ?? null,
        'recipeCuisine' => $recipe['cuisine'],
        'recipeCategory' => $recipe['category'],
        'keywords' => $recipe['name'].', '.$recipe['cuisine'].', '.$recipe['region'],
        'prepTime' => Cookbook::duration($recipe['prep']),
        'cookTime' => Cookbook::duration($recipe['cook']),
        'totalTime' => Cookbook::duration($total),
        'recipeYield' => $recipe['serves'].' servings',
        'recipeIngredient' => array_map(fn ($i) => $i[0], $recipe['ingredients']),
        'recipeInstructions' => array_map(fn ($s, $n) => ['@type' => 'HowToStep', 'position' => $n + 1, 'text' => $s], $recipe['steps'], array_keys($recipe['steps'])),
        'author' => ['@type' => 'Organization', 'name' => 'Global Market', 'url' => route('home')],
        'publisher' => ['@id' => route('home').'#store'],
        'datePublished' => Cookbook::UPDATED,
        'dateModified' => Cookbook::UPDATED,
        'url' => $url,
    ])" />
    @if($recipe['faqs'])
        <x-json-ld :data="[
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $recipe['faqs']),
        ]" />
    @endif
    <x-json-ld :data="[
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'African Food Discovery', 'item' => route('recipes.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $recipe['name']],
        ],
    ]" />
@endpush

@section('content')

<section class="container-x pt-8 pb-4">
    <nav class="text-xs uppercase tracking-widest text-ink-soft" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-brand-green">Home</a>
        <span class="mx-2">/</span>
        <a href="{{ route('recipes.index') }}" class="hover:text-brand-green">African Food Discovery</a>
        <span class="mx-2">/</span>
        <span class="text-ink">{{ $recipe['name'] }}</span>
    </nav>
</section>

<article class="container-x pb-20 grid lg:grid-cols-12 gap-10">
    <div class="lg:col-span-8 min-w-0">
        <p class="font-script text-2xl text-brand-red">{{ $recipe['region'] }}</p>
        <h1 class="mt-1 text-4xl sm:text-5xl lg:text-6xl leading-[1.02] text-ink text-balance">{{ $recipe['name'] }}</h1>
        <p class="mt-4 text-sm text-ink-soft">
            {{ $recipe['cuisine'] }} · Ready in about {{ $ready }} · Serves {{ $recipe['serves'] }}
        </p>

        @if($photo)
            <figure class="mt-6">
                <img src="{{ $photo['url'] }}" alt="{{ $recipe['name'] }}" width="{{ $photo['width'] }}" height="{{ $photo['height'] }}" fetchpriority="high"
                     class="w-full max-w-md aspect-[4/3] object-cover rounded-xl">
                <figcaption class="mt-2 text-xs text-ink-soft">@include('recipes._credit', ['photo' => $photo])</figcaption>
            </figure>
        @endif

        {{-- The direct answer comes first: it's what readers, and answer engines, are looking for. --}}
        <section class="mt-10">
            <h2 class="text-2xl sm:text-3xl text-ink">What is {{ $term }}?</h2>
            <p class="mt-4 text-lg leading-relaxed text-ink first-letter:font-display first-letter:text-5xl first-letter:float-left first-letter:mr-2 first-letter:leading-none first-letter:text-brand-red">{{ $recipe['answer'] }}</p>
            <p class="mt-4 text-ink-soft"><span class="font-semibold text-ink">Eat it with</span> {{ lcfirst($recipe['served_with']) }}.</p>
        </section>

        <section class="mt-10">
            <h2 class="font-display text-2xl text-ink">Ingredients</h2>
            <ul class="mt-4 space-y-2 text-base">
                @foreach($recipe['ingredients'] as [$text, $slugs])
                    @php($linked = collect((array) $slugs)->filter(fn ($s) => $s && $products->has($s)))
                    <li class="flex gap-3">
                        <span class="mt-2 w-1.5 h-1.5 rounded-full bg-brand-red shrink-0"></span>
                        <span>
                            {{ $text }}
                            @if($linked->isNotEmpty())
                                <span class="text-sm text-ink-soft">(we sell: @foreach($linked as $s)<a href="{{ route('product.show', $s) }}" class="text-brand-green hover:underline">{{ $products[$s]->name }}</a>{{ $loop->last ? '' : ', ' }}@endforeach)</span>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="mt-10">
            <h2 class="font-display text-2xl text-ink">How to make {{ $term }}</h2>
            <ol class="mt-4 space-y-4">
                @foreach($recipe['steps'] as $step)
                    <li class="flex gap-4">
                        <span class="shrink-0 w-8 h-8 rounded-full bg-brand-green text-white font-semibold flex items-center justify-center text-sm">{{ $loop->iteration }}</span>
                        <p class="pt-1 leading-relaxed">{{ $step }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        @if($recipe['tips'])
            <section class="mt-10">
                <h2 class="font-display text-2xl text-ink">Tips</h2>
                <ul class="mt-4 space-y-2 list-disc pl-5 text-ink-soft">
                    @foreach($recipe['tips'] as $tip)<li>{{ $tip }}</li>@endforeach
                </ul>
                @if(! empty($recipe['guide']) && ($g = Cookbook::guide($recipe['guide'])))
                    <p class="mt-4"><a href="{{ route('guides.show', $g['slug']) }}" class="font-semibold text-brand-green hover:underline">Read: {{ $g['title'] }}</a></p>
                @endif
            </section>
        @endif

        @if($recipe['faqs'])
            <section class="mt-10">
                <h2 class="font-display text-2xl text-ink">Questions people ask</h2>
                <div class="mt-4 space-y-5">
                    @foreach($recipe['faqs'] as [$q, $a])
                        <div>
                            <h3 class="font-semibold text-ink">{{ $q }}</h3>
                            <p class="mt-1 leading-relaxed text-ink-soft">{{ $a }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <p class="mt-12 text-xs text-ink-soft border-t border-sand pt-4">
            Written by the Global Market team in Overland Park, Kansas. Last reviewed {{ \Carbon\Carbon::parse(Cookbook::UPDATED)->format('F j, Y') }}.
            Cooking times are a guide; brands and stoves differ, so follow the directions on your pack.
        </p>
    </div>

    <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-32 self-start">
        @include('recipes._products', ['products' => $products, 'primary' => $primary])

        @if($related->isNotEmpty())
            <div class="rounded-3xl bg-cream ring-1 ring-sand p-5 sm:p-6">
                <h2 class="font-display text-lg text-ink">Goes well with</h2>
                <ul class="mt-3 space-y-3 text-sm">
                    @foreach($related as $r)
                        <li><a href="{{ route('recipes.show', $r['slug']) }}" class="font-semibold text-brand-green hover:underline">{{ $r['name'] }}</a><br><span class="text-ink-soft">{{ $r['summary'] }}</span></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </aside>
</article>

@endsection
