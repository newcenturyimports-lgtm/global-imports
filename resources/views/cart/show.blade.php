@extends('layouts.app')

@section('title', 'Your cart — Global Market')
@section('noindex', true)

@section('content')

<section class="container-x pt-10 pb-4">
    <h1 class="font-display text-3xl sm:text-4xl text-ink">Your cart</h1>
</section>

{{-- The cart lives in the browser (see quote-store.js), so this page is
     drawn by Alpine. Prices shown are for display; checkout re-prices. --}}
<section class="container-x pb-20" x-data>

    <div x-show="$store.quote.lines === 0" x-cloak class="max-w-xl mx-auto text-center py-16">
        <p class="font-display text-2xl text-ink">Your cart is empty.</p>
        <p class="mt-2 text-ink-soft">Add a few products and they'll show up here.</p>
        <a href="{{ route('home') }}" class="mt-6 btn-primary inline-flex">Start shopping</a>
    </div>

    <div x-show="$store.quote.lines > 0" x-cloak class="grid lg:grid-cols-12 gap-8 items-start">

        <div class="lg:col-span-8 rounded-3xl bg-white ring-1 ring-sand p-5 sm:p-7">
            <div class="divide-y divide-sand">
                <template x-for="item in $store.quote.items" :key="item.slug">
                    <div class="flex gap-4 py-4 first:pt-0 last:pb-0">
                        <a :href="'{{ url('product') }}/' + item.slug"
                           class="w-20 h-20 shrink-0 rounded-xl bg-white ring-1 ring-sand flex items-center justify-center overflow-hidden">
                            <template x-if="item.image">
                                <img :src="item.image" :alt="item.name" class="max-w-full max-h-full object-contain">
                            </template>
                            <template x-if="!item.image">
                                <span class="font-script text-brand-green text-xl" x-text="item.name.charAt(0)"></span>
                            </template>
                        </a>

                        <div class="flex-1 min-w-0">
                            <div class="text-[10px] font-semibold uppercase tracking-widest text-brand-green-dark truncate" x-text="item.brand"></div>
                            <a :href="'{{ url('product') }}/' + item.slug" class="font-display text-base leading-tight text-ink hover:text-brand-green" x-text="item.name"></a>
                            <div class="text-xs text-ink-soft mt-0.5" x-text="item.weight"></div>
                            <div class="mt-1 text-sm" :class="item.cents ? 'text-ink' : 'text-ink-soft'"
                                 x-text="item.cents ? $store.quote.money(item.cents) + ' each' : 'Price on request'"></div>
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
                            <div class="mt-2 text-sm font-semibold text-ink" x-show="item.cents" x-text="$store.quote.money(item.cents * item.qty)"></div>
                            <button type="button" @click="$store.quote.remove(item.slug)" class="block ml-auto mt-1 text-[11px] text-ink-soft hover:text-brand-red hover:underline">Remove</button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="mt-6 flex items-center justify-between">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-sm text-brand-green hover:underline">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
                    Continue shopping
                </a>
                <button type="button" @click="$store.quote.clear()" class="text-xs text-ink-soft hover:text-brand-red hover:underline">Clear cart</button>
            </div>
        </div>

        <div class="lg:col-span-4 rounded-3xl bg-white ring-1 ring-sand p-5 sm:p-7 lg:sticky lg:top-32">
            <h2 class="font-display text-xl text-ink">Order summary</h2>

            <template x-if="$store.quote.payable">
                <div>
                    <div class="mt-4 flex justify-between text-sm">
                        <span class="text-ink-soft">Subtotal</span>
                        <span class="font-semibold" x-text="$store.quote.money($store.quote.totalCents)"></span>
                    </div>
                    <div class="mt-2 flex justify-between text-sm">
                        <span class="text-ink-soft">Pickup in store</span>
                        <span class="font-semibold text-brand-green">Free</span>
                    </div>
                    <p class="mt-3 text-[11px] text-ink-soft">Any sales tax is shown on the payment page.</p>
                    <a href="{{ route('checkout.show') }}" class="mt-5 btn-primary w-full">Proceed to checkout</a>
                </div>
            </template>

            <template x-if="!$store.quote.paymentsOn">
                <p class="mt-4 text-sm text-ink-soft">
                    Online payment is coming soon. For now, order on WhatsApp and pay when you pick up.
                </p>
            </template>

            <template x-if="$store.quote.paymentsOn && !$store.quote.allPriced">
                <p class="mt-4 text-sm text-ink-soft">
                    Some items in your cart don't have an online price yet, so this order can't be paid online.
                    Order on WhatsApp and pay when you pick up, or send a quote request.
                    <span class="block mt-2">Or remove the items marked "Price on request" to check out the rest.</span>
                </p>
            </template>

            <form method="POST" action="{{ route('whatsapp.order') }}" target="_blank"
                  @submit="$refs.waItems.value = $store.quote.payload()" class="mt-3">
                @csrf
                <input type="hidden" name="items" x-ref="waItems">
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-full bg-[#25D366] hover:bg-[#1ebe5b] text-white font-semibold text-sm py-3 px-4">
                    <x-whatsapp-icon :size="18" /> Order on WhatsApp
                </button>
            </form>
            <a href="{{ route('quote.show') }}" class="mt-3 btn-ghost w-full">Request a quote</a>
        </div>
    </div>
</section>

@endsection
