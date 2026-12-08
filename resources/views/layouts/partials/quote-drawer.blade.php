{{-- Quote list drawer. Lives in the layout so the list is reachable from
     every page, and its contents come from the Alpine store, never the server. --}}
<div x-data x-show="$store.quote.open" x-cloak class="fixed inset-0 z-[60]" role="dialog" aria-modal="true" aria-label="Quote list">

    <div class="absolute inset-0 bg-ink/50" x-transition.opacity @click="$store.quote.open = false"></div>

    <div class="absolute inset-y-0 right-0 w-[26rem] max-w-[90%] bg-cream flex flex-col shadow-xl"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="translate-x-full"
         x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="translate-x-0"
         x-transition:leave-end="translate-x-full">

        <div class="flex items-center justify-between px-6 py-5 border-b border-sand bg-white">
            <div>
                <h2 class="font-display text-xl text-ink">Your quote list</h2>
                <p class="text-xs text-ink-soft mt-0.5">
                    <span x-text="$store.quote.lines"></span>
                    <span x-text="$store.quote.lines === 1 ? 'product' : 'products'"></span>
                </p>
            </div>
            <button @click="$store.quote.open = false" class="text-ink-soft hover:text-ink" aria-label="Close quote list">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="6" y1="6" x2="18" y2="18"/><line x1="6" y1="18" x2="18" y2="6"/></svg>
            </button>
        </div>

        {{-- A failed checkout lands back on whatever page it started from, so
             the drawer reopens itself to show why. --}}
        @error('checkout')
            <div x-init="$store.quote.open = true" class="mx-5 mt-4 rounded-xl bg-brand-red/10 text-brand-red text-sm px-4 py-3">{{ $message }}</div>
        @enderror

        {{-- Empty --}}
        <div x-show="$store.quote.lines === 0" class="flex-1 flex flex-col items-center justify-center px-8 text-center">
            <div class="w-14 h-14 rounded-full bg-brand-green/10 text-brand-green-dark flex items-center justify-center mb-4">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 5h2l2.2 10.2a2 2 0 002 1.6h7.5a2 2 0 002-1.55L21 8H7"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg>
            </div>
            <p class="font-display text-lg text-ink">Nothing here yet.</p>
            <p class="mt-1.5 text-sm text-ink-soft">Add products as you browse, then send us one request for all of them.</p>
            <a href="{{ route('home') }}" @click="$store.quote.open = false" class="mt-5 btn-secondary text-xs">Browse the catalogue</a>
        </div>

        {{-- Items --}}
        <div x-show="$store.quote.lines > 0" class="flex-1 overflow-y-auto px-5 py-4 space-y-3">
            <template x-for="item in $store.quote.items" :key="item.slug">
                <div class="flex gap-3 bg-white rounded-xl ring-1 ring-sand p-3">
                    <div class="w-16 h-16 shrink-0 rounded-lg bg-white ring-1 ring-sand flex items-center justify-center overflow-hidden">
                        <template x-if="item.image">
                            <img :src="item.image" :alt="item.name" class="max-w-full max-h-full object-contain">
                        </template>
                        <template x-if="!item.image">
                            <span class="font-script text-brand-green text-lg" x-text="item.name.charAt(0)"></span>
                        </template>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="text-[10px] font-semibold uppercase tracking-widest text-brand-green-dark truncate" x-text="item.brand"></div>
                        <div class="font-display text-sm leading-tight text-ink line-clamp-2" x-text="item.name"></div>
                        <div class="text-[11px] text-ink-soft mt-0.5" x-text="item.weight"></div>

                        <div class="mt-2 flex items-center gap-2">
                            <div class="inline-flex items-center rounded-full ring-1 ring-sand bg-cream">
                                <button @click="$store.quote.bump(item.slug, -1)" class="w-7 h-7 text-ink-soft hover:text-brand-red leading-none" aria-label="Decrease quantity">&minus;</button>
                                <input type="number" min="1" max="9999" :value="item.qty"
                                       @change="$store.quote.setQty(item.slug, $event.target.value)"
                                       class="w-11 bg-transparent border-0 p-0 text-center text-xs font-semibold focus:ring-0"
                                       aria-label="Quantity">
                                <button @click="$store.quote.bump(item.slug, 1)" class="w-7 h-7 text-ink-soft hover:text-brand-green leading-none" aria-label="Increase quantity">+</button>
                            </div>
                            <button @click="$store.quote.remove(item.slug)" class="text-[11px] text-ink-soft hover:text-brand-red hover:underline">Remove</button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <div x-show="$store.quote.lines > 0" class="border-t border-sand bg-white px-5 py-4">
            <form x-show="$store.quote.payable" method="POST" action="{{ route('checkout.start') }}"
                  @submit="$refs.payItems.value = $store.quote.payload()" class="mb-3">
                @csrf
                <input type="hidden" name="items" x-ref="payItems">
                <div class="flex items-baseline justify-between mb-2 text-sm">
                    <span class="text-ink-soft">Total</span>
                    <span class="font-display text-lg text-ink" x-text="$store.quote.money($store.quote.totalCents)"></span>
                </div>
                <button type="submit" class="btn-primary w-full !px-4">Pay now · pickup in store</button>
                <p class="mt-2 text-[11px] text-ink-soft text-center">
                    By paying you agree to our <a href="{{ route('policies.terms') }}" class="underline">terms</a>,
                    <a href="{{ route('policies.refunds') }}" class="underline">refunds</a> and
                    <a href="{{ route('policies.pickup') }}" class="underline">pickup</a> policies.
                </p>
            </form>
            <form method="POST" action="{{ route('whatsapp.order') }}" target="_blank"
                  @submit="$refs.waItems.value = $store.quote.payload()" class="mb-3">
                @csrf
                <input type="hidden" name="items" x-ref="waItems">
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-full bg-[#25D366] hover:bg-[#1ebe5b] text-white font-semibold text-sm py-3 px-4">
                    <x-whatsapp-icon :size="18" /> Order on WhatsApp
                </button>
                <p class="mt-1.5 text-[11px] text-ink-soft text-center">Opens WhatsApp with your list typed out. Pay when you pick up.</p>
            </form>
            <p x-show="!$store.quote.payable" class="text-[11px] text-ink-soft mb-3">
                Some items here don't have an online price yet — send a quote request and we'll confirm pack sizes and pricing.
            </p>
            <a href="{{ route('quote.show') }}" @click="$store.quote.open = false"
               class="btn-ghost w-full !px-4">
                <span x-text="$store.quote.payable ? 'Request a quote instead' : 'Request a quote'"></span>
            </a>
            <button @click="$store.quote.clear()" class="w-full mt-2 text-xs text-ink-soft hover:text-brand-red">Clear list</button>
        </div>
    </div>
</div>
