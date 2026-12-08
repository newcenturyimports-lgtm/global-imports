@extends('layouts.app')

@php($store = config('store'))

@section('content')
<section class="bg-grain">
    <div class="container-x py-14 lg:py-20">
        <span class="pill">Store policies</span>
        <h1 class="mt-5 font-display text-3xl sm:text-4xl lg:text-5xl text-balance text-ink">@yield('heading')</h1>
        <p class="mt-3 text-sm text-ink-soft">Last updated {{ $store['policies_updated'] }}</p>
    </div>
</section>

<section class="container-x py-12 lg:py-16 grid lg:grid-cols-12 gap-10">
    <article class="lg:col-span-8 prose max-w-none text-ink-soft prose-headings:font-display prose-headings:text-ink prose-strong:text-ink prose-a:text-brand-green">
        @yield('policy')
    </article>

    <aside class="lg:col-span-4 space-y-6 text-sm">
        <nav class="bg-white ring-1 ring-sand rounded-xl p-5">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-soft mb-3">Policies</h2>
            <ul class="space-y-2">
                @foreach([
                    'policies.refunds' => 'Refunds & returns',
                    'policies.pickup' => 'Pickup & delivery',
                    'policies.privacy' => 'Privacy policy',
                    'policies.terms' => 'Terms of service',
                ] as $route => $label)
                    <li>
                        <a href="{{ route($route) }}" class="{{ request()->routeIs($route) ? 'font-semibold text-ink' : 'text-brand-green hover:underline' }}">{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="bg-white ring-1 ring-sand rounded-xl p-5 space-y-1 text-ink-soft">
            <h2 class="text-xs font-semibold uppercase tracking-wider mb-3">Questions?</h2>
            <p class="font-medium text-ink">{{ $store['trading_name'] }}</p>
            <p>{{ $store['address'] }}</p>
            <p><a href="tel:{{ preg_replace('/[^\d+]/', '', $store['phone']) }}" class="text-brand-green hover:underline">{{ $store['phone'] }}</a></p>
            <p><a href="mailto:{{ $store['email'] }}" class="text-brand-green hover:underline">{{ $store['email'] }}</a></p>
            <p>{{ $store['hours'] }}</p>
        </div>
    </aside>
</section>
@endsection
