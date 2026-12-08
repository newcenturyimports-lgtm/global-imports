@php
    $waNumber = preg_replace('/\D/', '', (string) config('services.whatsapp.number'));

    // On a product page the chat opens already about that product.
    $waText = isset($product) && request()->routeIs('product.show')
        ? "Hello Global Market, I'd like to order ".$product['name'].(! empty($product['weight']) ? ' ('.$product['weight'].')' : '').":\n".route('product.show', $product['slug'])
        : "Hello Global Market, I'd like to place an order.";
@endphp

@if($waNumber)
    <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener"
       x-data x-show="! $store.quote.open"
       aria-label="Chat with Global Market on WhatsApp"
       style="bottom: max(1.25rem, env(safe-area-inset-bottom)); right: max(1.25rem, env(safe-area-inset-right));"
       class="fixed z-50 flex items-center gap-2 h-14 min-w-14 justify-center rounded-full bg-[#25D366] hover:bg-[#1ebe5b] text-white shadow-lg shadow-black/20 px-4 sm:px-5 transition hover:scale-105">
        <x-whatsapp-icon :size="26" />
        <span class="hidden sm:inline text-sm font-semibold">Order on WhatsApp</span>
    </a>
@endif
