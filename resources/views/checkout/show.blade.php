@extends('layouts.app')

@section('title', 'Checkout — Global Market')
@section('noindex', true)

@section('content')
@php($delivers = \App\Services\UberDirect::enabled())

<script>
    // The delivery price shown here is a preview from Uber; the server asks
    // Uber again when the order is placed and charges that figure.
    function checkoutForm(init) {
        return {
            ...init,
            fee: null,
            minutes: null,
            quoting: false,
            quoteError: '',
            get canPay() { return this.fulfilment === 'pickup' || this.fee !== null; },
            async getQuote() {
                this.quoting = true;
                this.quoteError = '';
                this.fee = null;
                try {
                    const res = await fetch(init.quoteUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': init.csrf },
                        body: JSON.stringify(this.addr),
                    });
                    if (res.status === 419 || res.status >= 500) {
                        throw new Error(`the store answered HTTP ${res.status}`);
                    }
                    const data = await res.json();
                    if (res.ok) {
                        this.fee = data.fee_cents;
                        this.minutes = data.minutes;
                    } else {
                        this.quoteError = data.message && !data.errors ? data.message : (Object.values(data.errors ?? {})[0]?.[0] ?? 'We couldn\'t price delivery to that address.');
                    }
                } catch (e) {
                    window.reportProblem?.(`Delivery price check failed in the browser: ${e.message}`);
                    this.quoteError = 'We couldn\'t reach the store just now. Please try again.';
                }
                this.quoting = false;
            },
        };
    }
</script>

<section class="container-x pt-10 pb-4">
    <nav class="text-xs uppercase tracking-widest text-ink-soft">
        <a href="{{ route('cart.show') }}" class="hover:text-brand-green">Cart</a>
        <span class="mx-2">/</span>
        <span class="text-ink">Details</span>
        <span class="mx-2">/</span>
        <span>Payment</span>
    </nav>
    <h1 class="mt-3 font-display text-3xl sm:text-4xl text-ink">Checkout</h1>
</section>

{{-- The order summary is drawn from the browser's cart; the server re-reads
     every price from the database when the form is submitted. --}}
<section class="container-x pb-20" x-data>

    <div x-show="!$store.quote.payable" x-cloak class="max-w-xl mx-auto text-center py-16">
        <p class="font-display text-2xl text-ink" x-text="$store.quote.lines === 0 ? 'Your cart is empty.' : 'This cart can\'t be paid online.'"></p>
        <p class="mt-2 text-ink-soft" x-show="$store.quote.lines > 0">
            <span x-show="$store.quote.paymentsOn">Some items don't have an online price yet.</span>
            Go back to your cart to remove them.
        </p>
        <a :href="$store.quote.lines === 0 ? '{{ route('home') }}' : '{{ route('cart.show') }}'" class="mt-6 btn-primary inline-flex"
           x-text="$store.quote.lines === 0 ? 'Start shopping' : 'Back to cart'"></a>
    </div>

    <form x-show="$store.quote.payable" x-cloak method="POST" action="{{ route('checkout.start') }}"
          x-data="checkoutForm(@js([
              'fulfilment' => $delivers ? old('fulfilment', 'pickup') : 'pickup',
              'addr' => [
                  'street' => old('street', ''), 'unit' => old('unit', ''),
                  'city' => old('city', ''), 'state' => old('state', 'KS'), 'zip' => old('zip', ''),
              ],
              'quoteUrl' => route('checkout.delivery-quote'),
              'csrf' => csrf_token(),
          ]))"
          @submit="$refs.items.value = $store.quote.payload()"
          class="grid lg:grid-cols-12 gap-8 items-start">
        @csrf
        <input type="hidden" name="items" x-ref="items">

        <div class="lg:col-span-7 space-y-6">

            @error('checkout')
                <p class="rounded-xl bg-brand-red/10 text-brand-red text-sm px-4 py-3">{{ $message }}</p>
            @enderror

            <div class="rounded-3xl bg-white ring-1 ring-sand p-5 sm:p-7">
                <h2 class="font-display text-xl text-ink">Your details</h2>
                <p class="mt-1 text-sm text-ink-soft">We'll use these to send your receipt and tell you when your order is ready. Fields marked <span class="text-brand-red">*</span> are required.</p>

                <div class="mt-5 space-y-4">
                    <div>
                        <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Full name <span class="text-brand-red" aria-hidden="true">*</span></label>
                        <input id="name" type="text" name="name" required autocomplete="name" placeholder="First and last name" value="{{ old('name') }}"
                               class="w-full rounded-xl border-sand focus:border-brand-green focus:ring-brand-green/30">
                        @error('name')<p class="mt-1 text-xs text-brand-red">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Email <span class="text-brand-red" aria-hidden="true">*</span></label>
                            <input id="email" type="email" name="email" required autocomplete="email" placeholder="you@example.com" value="{{ old('email') }}"
                                   class="w-full rounded-xl border-sand focus:border-brand-green focus:ring-brand-green/30">
                            @error('email')<p class="mt-1 text-xs text-brand-red">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Phone <span class="text-brand-red" aria-hidden="true">*</span></label>
                            <input id="phone" type="tel" name="phone" required autocomplete="tel" value="{{ old('phone') }}" placeholder="913-555-0100"
                                   class="w-full rounded-xl border-sand focus:border-brand-green focus:ring-brand-green/30">
                            <p class="mt-1 text-xs text-ink-soft">For delivery, the courier texts and calls this number.</p>
                            @error('phone')<p class="mt-1 text-xs text-brand-red">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-3xl bg-white ring-1 ring-sand p-5 sm:p-7">
                <h2 class="font-display text-xl text-ink">{{ $delivers ? 'Pickup or delivery' : 'Pickup' }}</h2>

                <label class="mt-4 flex gap-3 rounded-2xl p-4 cursor-pointer ring-1 ring-sand"
                       :class="fulfilment === 'pickup' && '!ring-2 !ring-brand-green bg-brand-green/5'">
                    <input type="radio" name="fulfilment" value="pickup" x-model="fulfilment" class="mt-1 text-brand-green focus:ring-brand-green">
                    <span class="text-sm">
                        <strong class="block text-ink">Pick up at {{ config('store.trading_name') }} — free</strong>
                        <span class="text-ink-soft">{{ config('store.address') }}<br>{{ config('store.hours') }}</span>
                        <span class="block mt-1 text-ink-soft">We'll email you when it's ready. Orders are held for {{ config('store.pickup_hold_days') }} days.</span>
                    </span>
                </label>

                @if($delivers)
                    <label class="mt-3 flex gap-3 rounded-2xl p-4 cursor-pointer ring-1 ring-sand"
                           :class="fulfilment === 'delivery' && '!ring-2 !ring-brand-green bg-brand-green/5'">
                        <input type="radio" name="fulfilment" value="delivery" x-model="fulfilment" class="mt-1 text-brand-green focus:ring-brand-green">
                        <span class="text-sm">
                            <strong class="block text-ink">Deliver it to me</strong>
                            <span class="text-ink-soft">An Uber courier brings it from the store, usually the same day. Enter your address to see the price.</span>
                        </span>
                    </label>

                    <div x-show="fulfilment === 'delivery'" x-cloak class="mt-5 space-y-4">
                        <div>
                            <label for="street" class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Street address <span class="text-brand-red" aria-hidden="true">*</span></label>
                            <input id="street" type="text" name="street" x-model="addr.street" @input="fee = null" :required="fulfilment === 'delivery'" autocomplete="address-line1"
                                   class="w-full rounded-xl border-sand focus:border-brand-green focus:ring-brand-green/30">
                            @error('street')<p class="mt-1 text-xs text-brand-red">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="unit" class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Apt, suite or unit <span class="normal-case font-normal">(optional)</span></label>
                            <input id="unit" type="text" name="unit" x-model="addr.unit" @input="fee = null" autocomplete="address-line2"
                                   class="w-full rounded-xl border-sand focus:border-brand-green focus:ring-brand-green/30">
                        </div>
                        <div class="grid grid-cols-6 gap-4">
                            <div class="col-span-6 sm:col-span-3">
                                <label for="city" class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">City <span class="text-brand-red" aria-hidden="true">*</span></label>
                                <input id="city" type="text" name="city" x-model="addr.city" @input="fee = null" :required="fulfilment === 'delivery'" autocomplete="address-level2"
                                       class="w-full rounded-xl border-sand focus:border-brand-green focus:ring-brand-green/30">
                                @error('city')<p class="mt-1 text-xs text-brand-red">{{ $message }}</p>@enderror
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <label for="state" class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">State <span class="text-brand-red" aria-hidden="true">*</span></label>
                                <input id="state" type="text" name="state" maxlength="2" x-model="addr.state" @input="fee = null" :required="fulfilment === 'delivery'" autocomplete="address-level1"
                                       class="w-full rounded-xl border-sand uppercase focus:border-brand-green focus:ring-brand-green/30">
                                @error('state')<p class="mt-1 text-xs text-brand-red">{{ $message }}</p>@enderror
                            </div>
                            <div class="col-span-4 sm:col-span-2">
                                <label for="zip" class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">ZIP <span class="text-brand-red" aria-hidden="true">*</span></label>
                                <input id="zip" type="text" name="zip" inputmode="numeric" x-model="addr.zip" @input="fee = null" :required="fulfilment === 'delivery'" autocomplete="postal-code"
                                       class="w-full rounded-xl border-sand focus:border-brand-green focus:ring-brand-green/30">
                                @error('zip')<p class="mt-1 text-xs text-brand-red">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div>
                            <label for="delivery_notes" class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Notes for the courier <span class="normal-case font-normal">(optional)</span></label>
                            <input id="delivery_notes" type="text" name="delivery_notes" maxlength="280" value="{{ old('delivery_notes') }}" placeholder="Gate code, which door, leave with the front desk…"
                                   class="w-full rounded-xl border-sand focus:border-brand-green focus:ring-brand-green/30">
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <button type="button" @click="getQuote()" :disabled="quoting" class="btn-ghost !py-2 text-sm">
                                <span x-text="quoting ? 'Checking…' : (fee === null ? 'Check delivery price' : 'Check again')"></span>
                            </button>
                            <p x-show="fee !== null" class="text-sm text-ink">
                                Delivery: <strong x-text="$store.quote.money(fee)"></strong>
                                <span class="text-ink-soft" x-show="minutes">· about <span x-text="minutes"></span> min once the courier collects it</span>
                            </p>
                        </div>
                        <p x-show="quoteError" x-text="quoteError" class="rounded-xl bg-brand-red/10 text-brand-red text-sm px-4 py-3"></p>
                        <p class="text-xs text-ink-soft">The courier will call or text the phone number above. You'll get a text with a live tracking link when they're on the way.</p>
                    </div>
                @else
                    <p class="mt-3 text-xs text-ink-soft">Delivery is coming soon.</p>
                @endif
            </div>
        </div>

        <div class="lg:col-span-5 rounded-3xl bg-white ring-1 ring-sand p-5 sm:p-7 lg:sticky lg:top-32">
            <div class="flex items-baseline justify-between">
                <h2 class="font-display text-xl text-ink">Order summary</h2>
                <a href="{{ route('cart.show') }}" class="text-xs font-semibold text-brand-green hover:underline">Edit cart</a>
            </div>

            <div class="mt-4 divide-y divide-sand text-sm">
                <template x-for="item in $store.quote.items" :key="item.slug">
                    <div class="flex justify-between gap-4 py-2.5">
                        <span class="text-ink min-w-0">
                            <span x-text="item.qty"></span> × <span x-text="item.name"></span>
                            <span class="text-ink-soft" x-text="item.weight"></span>
                        </span>
                        <span class="shrink-0" x-text="$store.quote.money(item.cents * item.qty)"></span>
                    </div>
                </template>
            </div>

            <div class="mt-3 pt-3 border-t border-sand space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-ink-soft">Subtotal</span><span x-text="$store.quote.money($store.quote.totalCents)"></span></div>
                <div class="flex justify-between" x-show="fulfilment === 'pickup'"><span class="text-ink-soft">Pickup</span><span class="text-brand-green">Free</span></div>
                <div class="flex justify-between" x-show="fulfilment === 'delivery'" x-cloak>
                    <span class="text-ink-soft">Delivery by Uber</span>
                    <span x-text="fee === null ? 'Check price' : $store.quote.money(fee)" :class="fee === null && 'text-ink-soft'"></span>
                </div>
                <div class="flex justify-between font-semibold text-base pt-2"><span>Total</span><span x-text="$store.quote.money($store.quote.totalCents + (fulfilment === 'delivery' ? (fee || 0) : 0))"></span></div>
            </div>
            <p class="mt-2 text-[11px] text-ink-soft">Any sales tax is added on the payment page.</p>
            <p x-show="!canPay" x-cloak class="mt-4 text-xs text-brand-red">Check the delivery price before you pay.</p>

            <button type="submit" :disabled="!canPay" class="mt-6 btn-primary w-full disabled:opacity-50 disabled:cursor-not-allowed">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
                Continue to secure payment
            </button>
            <p class="mt-3 text-[11px] text-ink-soft text-center">
                You'll pay on Stripe's secure page. By paying you agree to our
                <a href="{{ route('policies.terms') }}" class="underline">terms</a>,
                <a href="{{ route('policies.refunds') }}" class="underline">refunds</a> and
                <a href="{{ route('policies.pickup') }}" class="underline">pickup</a> policies.
            </p>
        </div>
    </form>
</section>

@endsection
