@extends('layouts.app')

@section('title', 'Your quote request — Global Market')

@section('content')

<section class="bg-grain">
    <div class="container-x py-12 lg:py-16">
        <span class="pill">Review &amp; submit</span>
        <h1 class="mt-5 font-display text-3xl sm:text-4xl lg:text-5xl text-ink text-balance">
            Send your <em class="text-brand-red font-script not-italic">quote request</em>.
        </h1>
        <p class="mt-4 max-w-2xl text-base text-ink-soft">
            Check your quantities, add your details, and we'll come back with pricing
            and availability within one business day.
        </p>
    </div>
</section>

<section class="container-x py-10 lg:py-14" x-data>

    {{-- Empty list: nothing to submit --}}
    <div x-show="$store.quote.lines === 0" x-cloak class="max-w-xl mx-auto text-center py-16">
        <p class="font-display text-2xl text-ink">Your quote list is empty.</p>
        <p class="mt-2 text-ink-soft">Add a few products and they'll show up here.</p>
        <a href="{{ route('home') }}" class="mt-6 btn-primary inline-flex">Browse the catalogue</a>
    </div>

    {{-- Order on WhatsApp: no form to fill in, pay at pickup. --}}
    <form x-show="$store.quote.lines > 0" x-cloak method="POST" action="{{ route('whatsapp.order') }}" target="_blank"
          @submit="$refs.waItems.value = $store.quote.payload()"
          class="mb-6 rounded-3xl bg-[#25D366]/10 ring-1 ring-[#25D366]/40 p-5 sm:p-7 flex flex-wrap items-center justify-between gap-4">
        @csrf
        <input type="hidden" name="items" x-ref="waItems">
        <div>
            <p class="font-display text-xl text-ink">Order on WhatsApp</p>
            <p class="text-sm text-ink-soft mt-1">We'll open WhatsApp with your list typed out. Send it, and we'll confirm and have it ready for pickup. Pay in store.</p>
            @error('items')<p class="mt-2 text-sm text-brand-red">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-[#25D366] hover:bg-[#1ebe5b] text-white font-semibold px-6 py-3">
            <x-whatsapp-icon :size="20" /> Order on WhatsApp
        </button>
    </form>

    {{-- Pay online: only when every item has a price. Its own form, since
         forms can't nest inside the quote form below. --}}
    <form x-show="$store.quote.payable" x-cloak method="POST" action="{{ route('checkout.start') }}"
          @submit="$refs.payItems.value = $store.quote.payload()"
          class="mb-8 rounded-3xl bg-brand-green-deep text-cream p-5 sm:p-7 flex flex-wrap items-center justify-between gap-4">
        @csrf
        <input type="hidden" name="items" x-ref="payItems">
        <div>
            <p class="font-display text-xl text-white">
                Pay now — <span x-text="$store.quote.money($store.quote.totalCents)"></span>
            </p>
            <p class="text-sm text-cream/80 mt-1">Secure card payment by Stripe. Pick up at Global Market, Overland Park.</p>
            <p class="text-xs text-cream/70 mt-1">
                By paying you agree to our <a href="{{ route('policies.terms') }}" class="underline">terms</a>,
                <a href="{{ route('policies.refunds') }}" class="underline">refunds</a> and
                <a href="{{ route('policies.pickup') }}" class="underline">pickup</a> policies.
            </p>
            @error('checkout')<p class="mt-2 text-sm text-brand-gold">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn-primary">Pay now</button>
    </form>

    <form x-show="$store.quote.lines > 0" x-cloak method="POST" action="{{ route('quote.submit') }}"
          @submit="$refs.items.value = $store.quote.payload()"
          class="grid lg:grid-cols-12 gap-8 items-start">
        @csrf
        <input type="hidden" name="items" x-ref="items">
        <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden">

        {{-- Items --}}
        <div class="lg:col-span-7">
            <div class="rounded-3xl bg-white ring-1 ring-sand p-5 sm:p-7">
                <div class="flex items-baseline justify-between mb-5">
                    <h2 class="font-display text-xl text-ink">
                        <span x-text="$store.quote.lines"></span>
                        <span x-text="$store.quote.lines === 1 ? 'product' : 'products'"></span>
                    </h2>
                    <button type="button" @click="$store.quote.clear()" class="text-xs text-ink-soft hover:text-brand-red hover:underline">Clear list</button>
                </div>

                @error('items')
                    <p class="mb-4 rounded-xl bg-brand-red/10 text-brand-red text-sm px-4 py-3">{{ $message }}</p>
                @enderror

                <div class="divide-y divide-sand">
                    <template x-for="item in $store.quote.items" :key="item.slug">
                        <div class="flex gap-4 py-4 first:pt-0">
                            <div class="w-20 h-20 shrink-0 rounded-xl bg-white ring-1 ring-sand flex items-center justify-center overflow-hidden">
                                <template x-if="item.image">
                                    <img :src="item.image" :alt="item.name" class="max-w-full max-h-full object-contain">
                                </template>
                                <template x-if="!item.image">
                                    <span class="font-script text-brand-green text-xl" x-text="item.name.charAt(0)"></span>
                                </template>
                            </div>

                            <div class="flex-1 min-w-0">
                                <div class="text-[10px] font-semibold uppercase tracking-widest text-brand-green-dark truncate" x-text="item.brand"></div>
                                <div class="font-display text-base leading-tight text-ink" x-text="item.name"></div>
                                <div class="text-xs text-ink-soft mt-0.5" x-text="item.weight"></div>
                            </div>

                            <div class="shrink-0 text-right">
                                <div class="inline-flex items-center rounded-full ring-1 ring-sand bg-cream">
                                    <button type="button" @click="$store.quote.bump(item.slug, -1)" class="w-8 h-8 text-ink-soft hover:text-brand-red leading-none" aria-label="Decrease quantity">&minus;</button>
                                    <input type="number" min="1" max="9999" :value="item.qty"
                                           @change="$store.quote.setQty(item.slug, $event.target.value)"
                                           class="w-12 bg-transparent border-0 p-0 text-center text-sm font-semibold focus:ring-0"
                                           aria-label="Quantity">
                                    <button type="button" @click="$store.quote.bump(item.slug, 1)" class="w-8 h-8 text-ink-soft hover:text-brand-green leading-none" aria-label="Increase quantity">+</button>
                                </div>
                                <button type="button" @click="$store.quote.remove(item.slug)" class="block ml-auto mt-2 text-[11px] text-ink-soft hover:text-brand-red hover:underline">Remove</button>
                            </div>
                        </div>
                    </template>
                </div>

                <a href="{{ route('home') }}" class="mt-5 inline-flex items-center gap-1.5 text-sm text-brand-green hover:underline">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
                    Add more products
                </a>
            </div>
        </div>

        {{-- Details --}}
        <div class="lg:col-span-5">
            <div class="rounded-3xl bg-white ring-1 ring-sand p-5 sm:p-7 lg:sticky lg:top-32">
                <h2 class="font-display text-xl text-ink mb-5">Your details</h2>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Name</label>
                        <input type="text" name="name" required value="{{ old('name') }}"
                               class="w-full rounded-xl border-sand focus:border-brand-green focus:ring-brand-green/30">
                        @error('name')<p class="mt-1 text-xs text-brand-red">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Company / Store <span class="opacity-50">(optional)</span></label>
                        <input type="text" name="company" value="{{ old('company') }}"
                               class="w-full rounded-xl border-sand focus:border-brand-green focus:ring-brand-green/30">
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Email</label>
                            <input type="email" name="email" required value="{{ old('email') }}"
                                   class="w-full rounded-xl border-sand focus:border-brand-green focus:ring-brand-green/30">
                            @error('email')<p class="mt-1 text-xs text-brand-red">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Phone <span class="opacity-50">(optional)</span></label>
                            <input type="tel" name="phone" value="{{ old('phone') }}"
                                   class="w-full rounded-xl border-sand focus:border-brand-green focus:ring-brand-green/30">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Delivery destination <span class="opacity-50">(optional)</span></label>
                        <input type="text" name="destination" placeholder="City, state — or pickup" value="{{ old('destination') }}"
                               class="w-full rounded-xl border-sand focus:border-brand-green focus:ring-brand-green/30">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Notes <span class="opacity-50">(optional)</span></label>
                        <textarea name="message" rows="3" placeholder="Timing, pack preferences, anything else we should know."
                                  class="w-full rounded-xl border-sand focus:border-brand-green focus:ring-brand-green/30">{{ old('message') }}</textarea>
                    </div>
                </div>

                <button type="submit" class="btn-primary w-full mt-6">
                    Send quote request on WhatsApp
                </button>
                <p class="mt-3 text-[11px] text-ink-soft text-center">
                    Opens WhatsApp with your list typed out. No payment is taken now.
                </p>
            </div>
        </div>
    </form>
</section>

@endsection
