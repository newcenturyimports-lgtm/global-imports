{{-- "Shop the ingredients": the catalogue products a recipe or guide uses,
     each with its own Add button. Where an ingredient lists alternative
     brands, "Add all" takes one of each ($primary), not every brand. --}}
@if($products->isNotEmpty())
    {{-- toBase(): on an Eloquent collection only() matches model ids, not keys. --}}
    {{-- Only priced products can be bought online, so only they go in "Add all". --}}
    @php($lines = $products->toBase()->only($primary ?? [])->values()->map(fn ($p) => $p->cartLine())->filter(fn ($l) => $l['cents'])->values())
    <div class="rounded-3xl bg-white ring-1 ring-sand p-5 sm:p-6" x-data="{ lines: @js($lines), added: false }">
        <h2 class="font-display text-xl text-ink">{{ $heading ?? 'Shop the ingredients' }}</h2>
        <p class="mt-1 text-xs text-ink-soft">Sold at Global Market, Overland Park. Order online for pickup or delivery.</p>

        <ul class="mt-4 divide-y divide-sand">
            @foreach($products as $product)
                @php($line = $product->cartLine())
                <li class="flex items-center gap-3 py-3">
                    <a href="{{ route('product.show', $product->slug) }}" class="w-12 h-12 shrink-0 rounded-lg bg-white ring-1 ring-sand flex items-center justify-center overflow-hidden">
                        @if($line['image'])
                            <img src="{{ $line['image'] }}" alt="{{ $product->name }}" width="48" height="64" loading="lazy" class="max-w-full max-h-full object-contain">
                        @else
                            <span class="font-script text-brand-green">{{ mb_substr($product->name, 0, 1) }}</span>
                        @endif
                    </a>
                    <div class="flex-1 min-w-0">
                        <a href="{{ route('product.show', $product->slug) }}" class="block text-sm font-semibold text-ink hover:text-brand-green leading-tight">{{ $product->name }}</a>
                        <span class="text-xs text-ink-soft">{{ $product->weight }} · {{ $line['cents'] ? \App\Models\Order::money($line['cents']) : 'Price on request' }}</span>
                    </div>
                    @if(! $line['cents'])
                        <a href="{{ route('inquire', $product->slug) }}" class="shrink-0 rounded-full px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider ring-1 ring-sand text-ink-soft hover:text-brand-green">Ask</a>
                    @else
                    <button type="button" x-data="{ line: @js($line) }" @click="$store.quote.add(line)"
                            class="shrink-0 rounded-full px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider transition-colors"
                            :class="$store.quote.has(line.slug) ? 'bg-brand-green/10 text-brand-green-dark ring-1 ring-brand-green/30' : 'bg-brand-red text-white hover:bg-brand-red-dark'">
                        <span x-show="!$store.quote.has(line.slug)">Add</span>
                        <span x-show="$store.quote.has(line.slug)" x-cloak>In cart</span>
                    </button>
                    @endif
                </li>
            @endforeach
        </ul>

        @if($lines->count() > 1)
            <button type="button" class="mt-4 btn-primary w-full"
                    @click="lines.forEach(l => { if (! $store.quote.has(l.slug)) $store.quote.add(l) }); added = true; $store.quote.open = true">
                <span x-show="!added">Add all {{ $lines->count() }} to cart</span>
                <span x-show="added" x-cloak>Added: view cart</span>
            </button>
        @endif
    </div>
@endif
