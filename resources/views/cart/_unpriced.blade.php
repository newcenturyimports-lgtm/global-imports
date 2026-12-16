{{-- Shown when the cart holds something with no online price (added before
     prices were set, or a price was since removed). Those can't be paid for,
     so the customer takes them out and checks out the rest. --}}
<div x-show="$store.quote.unpricedCount > 0" x-cloak
     class="{{ ($compact ?? false) ? 'mb-3 text-[11px]' : 'mt-4 text-sm' }} rounded-xl bg-brand-red/10 text-brand-red px-3 py-2.5">
    <span x-text="$store.quote.unpricedCount === 1 ? '1 item has' : $store.quote.unpricedCount + ' items have'"></span>
    no online price yet, so it can't be bought online.
    <button type="button" @click="$store.quote.removeUnpriced()" class="font-semibold underline">
        Remove <span x-text="$store.quote.unpricedCount === 1 ? 'it' : 'them'"></span> and check out
    </button>
</div>

{{-- Payments switched off on this server (no Stripe key). --}}
<div x-show="!$store.quote.paymentsOn" x-cloak
     class="{{ ($compact ?? false) ? 'mb-3 text-[11px]' : 'mt-4 text-sm' }} rounded-xl bg-cream ring-1 ring-sand text-ink-soft px-3 py-2.5">
    Online checkout is unavailable right now. Please call us on {{ config('store.phone') }}.
</div>
