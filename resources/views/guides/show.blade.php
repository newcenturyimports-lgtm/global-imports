@extends('layouts.app')

@php
    use App\Support\Cookbook;
    use Illuminate\Support\Str;
@endphp

@section('title', $guide['title'].' — Global Market')
@section('meta_description', $guide['description'])
@section('og_type', 'article')

@push('head')
    <x-json-ld :data="[
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $guide['title'],
        'description' => $guide['description'],
        'author' => ['@type' => 'Organization', 'name' => 'Global Market', 'url' => route('home')],
        'publisher' => ['@id' => route('home').'#store'],
        'datePublished' => Cookbook::UPDATED,
        'dateModified' => Cookbook::UPDATED,
        'mainEntityOfPage' => route('guides.show', $guide['slug']),
    ]" />
    @if(! empty($guide['glossary']))
        <x-json-ld :data="[
            '@context' => 'https://schema.org',
            '@type' => 'DefinedTermSet',
            'name' => $guide['name'],
            'hasDefinedTerm' => collect($guide['glossary'])->flatten(1)->map(fn ($e) => array_filter([
                '@type' => 'DefinedTerm',
                'name' => $e[0],
                'alternateName' => $e[1],
                'description' => $e[2],
                'url' => route('guides.show', $guide['slug']).'#'.Str::slug($e[0]),
            ]))->values()->all(),
        ]" />
    @endif
    @if(! empty($guide['faqs']))
        <x-json-ld :data="[
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $guide['faqs']),
        ]" />
    @endif
@endpush

@section('content')

<section class="container-x pt-8 pb-4">
    <nav class="text-xs uppercase tracking-widest text-ink-soft" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-brand-green">Home</a>
        <span class="mx-2">/</span>
        <a href="{{ route('recipes.index') }}" class="hover:text-brand-green">African Food Discovery</a>
        <span class="mx-2">/</span>
        <span class="text-ink">{{ $guide['name'] }}</span>
    </nav>
</section>

<article class="container-x pb-20 grid lg:grid-cols-12 gap-10">
    <div class="lg:col-span-8 min-w-0">
        <p class="font-script text-2xl text-brand-red">African Food Discovery</p>
        <h1 class="mt-1 text-4xl sm:text-5xl leading-[1.05] text-ink text-balance">{{ $guide['title'] }}</h1>

        <section class="mt-8">
            <h2 class="sr-only">The short answer</h2>
            <p class="text-lg leading-relaxed text-ink first-letter:font-display first-letter:text-5xl first-letter:float-left first-letter:mr-2 first-letter:leading-none first-letter:text-brand-red">{{ $guide['answer'] }}</p>
        </section>

        @foreach($guide['sections'] ?? [] as [$heading, $paragraphs])
            <section class="mt-10">
                <h2 class="font-display text-2xl text-ink">{{ $heading }}</h2>
                @foreach($paragraphs as $p)
                    <p class="mt-3 leading-relaxed text-ink-soft">{{ $p }}</p>
                @endforeach
            </section>
        @endforeach

        @if(! empty($guide['table']))
            <section class="mt-10">
                <h2 class="font-display text-2xl text-ink">Side by side</h2>
                <div class="mt-4 overflow-x-auto rounded-2xl ring-1 ring-sand bg-white">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-cream">
                            <tr>@foreach($guide['table']['head'] as $h)<th scope="col" class="px-4 py-3 font-semibold text-ink">{{ $h }}</th>@endforeach</tr>
                        </thead>
                        <tbody class="divide-y divide-sand">
                            @foreach($guide['table']['rows'] as $row)
                                <tr>
                                    @foreach($row as $cell)
                                        @if($loop->first)<th scope="row" class="px-4 py-3 font-semibold text-ink">{{ $cell }}</th>@else<td class="px-4 py-3 text-ink-soft">{{ $cell }}</td>@endif
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @foreach($guide['glossary'] ?? [] as $region => $entries)
            <section class="mt-12">
                <h2 class="font-display text-2xl sm:text-3xl text-ink">{{ $region }}</h2>
                <div class="mt-4 space-y-6">
                    @foreach($entries as [$term, $aka, $definition, $slugs, $recipeSlug])
                        <div id="{{ Str::slug($term) }}" class="scroll-mt-32 border-t border-ink/15 pt-5">
                            <div>
                                <h3 class="font-display text-xl text-ink">What is {{ $term }}?</h3>
                                @if($aka)<p class="text-xs uppercase tracking-wider text-ink-soft mt-1">Also called: {{ $aka }}</p>@endif
                            </div>
                            <div class="mt-2">
                                <p class="leading-relaxed text-ink-soft">{{ $definition }}</p>
                                @php($have = collect($slugs)->filter(fn ($s) => $products->has($s)))
                                <p class="mt-3 text-sm">
                                    @if($have->isNotEmpty())
                                        <span class="text-ink">Buy:</span>
                                        @foreach($have as $s)
                                            <a href="{{ route('product.show', $s) }}" class="text-brand-green hover:underline">{{ $products[$s]->name }}</a>@if(! $loop->last) · @endif
                                        @endforeach
                                    @endif
                                    @if($recipeSlug && ($r = Cookbook::recipe($recipeSlug)))
                                        <span class="block mt-1"><span class="text-ink">Cook:</span> <a href="{{ route('recipes.show', $recipeSlug) }}" class="text-brand-green hover:underline">{{ $r['name'] }}</a></span>
                                    @endif
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        @if(! empty($guide['faqs']))
            <section class="mt-10">
                <h2 class="font-display text-2xl text-ink">Questions people ask</h2>
                <div class="mt-4 space-y-5">
                    @foreach($guide['faqs'] as [$q, $a])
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
            Product details come from each pack's label; check the pack for ingredients and allergens.
        </p>
    </div>

    <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-32 self-start">
        @if(! empty($guide['products']))
            @include('recipes._products', ['products' => $products, 'primary' => [], 'heading' => $guide['products_heading'] ?? 'Shop the products'])
        @endif

        @if($recipes->isNotEmpty())
            <div class="rounded-3xl bg-cream ring-1 ring-sand p-5 sm:p-6">
                <h2 class="font-display text-lg text-ink">Cook it</h2>
                <ul class="mt-3 space-y-3 text-sm">
                    @foreach($recipes as $r)
                        <li><a href="{{ route('recipes.show', $r['slug']) }}" class="font-semibold text-brand-green hover:underline">{{ $r['name'] }}</a><br><span class="text-ink-soft">{{ $r['summary'] }}</span></li>
                    @endforeach
                </ul>
                <a href="{{ route('recipes.index') }}" class="mt-4 inline-block text-sm font-semibold text-brand-red underline underline-offset-4">More African food to discover</a>
            </div>
        @endif
    </aside>
</article>

@endsection
