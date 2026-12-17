@extends('admin.layout')

@section('title', 'Order '.$order->number)

@section('content')
    <a href="{{ route('admin.orders.index') }}" class="text-sm text-brand-green hover:underline">← All orders</a>

    <div class="mt-3 mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-display text-2xl text-ink">Order {{ $order->number }}</h1>
        <span class="rounded-full px-3 py-1 text-xs font-semibold bg-cream ring-1 ring-sand">{{ $order->statusLabel() }}</span>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white ring-1 ring-sand rounded-xl overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-cream text-left text-xs uppercase tracking-wider text-ink-soft">
                    <tr>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3 text-right">Qty</th>
                        <th class="px-4 py-3 text-right">Each</th>
                        <th class="px-4 py-3 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sand">
                    @foreach($order->items as $item)
                        <tr>
                            <td class="px-4 py-2">{{ $item->name }}<div class="text-xs text-ink-soft">{{ $item->brand }}{{ $item->weight ? ' · '.$item->weight : '' }}</div></td>
                            <td class="px-4 py-2 text-right">{{ $item->qty }}</td>
                            <td class="px-4 py-2 text-right">{{ \App\Models\Order::money($item->unit_cents) }}</td>
                            <td class="px-4 py-2 text-right">{{ \App\Models\Order::money($item->line_cents) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="text-sm">
                    <tr><td colspan="3" class="px-4 pt-3 text-right text-ink-soft">Subtotal</td><td class="px-4 pt-3 text-right">{{ \App\Models\Order::money($order->subtotal_cents) }}</td></tr>
                    @if($order->delivery_fee_cents)
                        <tr><td colspan="3" class="px-4 text-right text-ink-soft">Delivery</td><td class="px-4 text-right">{{ \App\Models\Order::money($order->delivery_fee_cents) }}</td></tr>
                    @endif
                    <tr><td colspan="3" class="px-4 text-right text-ink-soft">Tax</td><td class="px-4 text-right">{{ \App\Models\Order::money($order->tax_cents) }}</td></tr>
                    <tr><td colspan="3" class="px-4 pb-3 text-right font-semibold">Total</td><td class="px-4 pb-3 text-right font-semibold">{{ \App\Models\Order::money($order->total_cents) }}</td></tr>
                </tfoot>
            </table>
        </div>

        <div class="space-y-6">
            <div class="bg-white ring-1 ring-sand rounded-xl p-4 text-sm space-y-1">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-soft mb-2">Customer</h2>
                <div class="font-medium">{{ $order->name ?? '—' }}</div>
                @if($order->email)<div><a href="mailto:{{ $order->email }}" class="text-brand-green hover:underline">{{ $order->email }}</a></div>@endif
                @if($order->phone)<div><a href="tel:{{ $order->phone }}" class="text-brand-green hover:underline">{{ $order->phone }}</a></div>@endif
                @unless($order->isDelivery())
                    <div class="pt-2 text-ink-soft">Pickup at Global Market</div>
                @endunless
            </div>

            @if($order->isDelivery())
                <div class="bg-white ring-1 ring-sand rounded-xl p-4 text-sm space-y-2">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-soft">Uber delivery</h2>
                    <div>{{ $order->deliveryAddressLine() }}</div>
                    @if($order->delivery_notes)<div class="text-ink-soft">“{{ $order->delivery_notes }}”</div>@endif
                    <div class="font-medium">{{ \App\Services\UberDirect::statusLabel($order->delivery_status) }}</div>
                    @if($order->tracking_url)
                        <a href="{{ $order->tracking_url }}" target="_blank" rel="noopener" class="block text-brand-green hover:underline">Live tracking →</a>
                    @endif

                    @if($order->canRequestCourier())
                        <form method="POST" action="{{ route('admin.orders.courier', $order) }}" onsubmit="return confirm('Packed and ready? This books an Uber courier to collect {{ $order->number }} now.')">
                            @csrf
                            <button class="btn-primary w-full !py-2 text-xs mt-1">Request Uber courier</button>
                        </form>
                        <p class="text-xs text-ink-soft">Press this once the order is packed. A courier usually arrives within 10–20 minutes.</p>
                    @endif

                    @if($order->uber_delivery_id && ! in_array($order->delivery_status, \App\Services\UberDirect::FINISHED, true))
                        <div class="flex gap-2 pt-1">
                            <form method="POST" action="{{ route('admin.orders.courier.refresh', $order) }}" class="flex-1">
                                @csrf
                                <button class="btn-ghost w-full !py-1.5 text-xs">Refresh status</button>
                            </form>
                            <form method="POST" action="{{ route('admin.orders.courier.cancel', $order) }}" class="flex-1" onsubmit="return confirm('Cancel the Uber courier for {{ $order->number }}?')">
                                @csrf
                                <button class="w-full rounded-full ring-1 ring-brand-red text-brand-red !py-1.5 text-xs">Cancel courier</button>
                            </form>
                        </div>
                    @endif
                </div>
            @endif

            @if($order->canMarkReady())
                <form method="POST" action="{{ route('admin.orders.ready', $order) }}" onsubmit="return confirm('Packed? This emails {{ $order->email }} that {{ $order->number }} is ready to collect.')">
                    @csrf
                    <button class="btn-primary w-full !py-2 text-xs">Ready for pickup: email the customer</button>
                </form>
            @elseif(! $order->isDelivery() && $order->ready_at && $order->status === \App\Models\Order::PAID)
                <p class="text-xs text-ink-soft text-center">Customer told it's ready {{ $order->ready_at->timezone('America/Chicago')->format('M j, g:ia') }}</p>
            @endif

            @if(! $order->isDelivery() && $order->canMoveTo(\App\Models\Order::COLLECTED))
                <form method="POST" action="{{ route('admin.orders.collected', $order) }}" onsubmit="return confirm('Mark {{ $order->number }} as collected?')">
                    @csrf
                    <button class="btn-primary w-full !py-2 text-xs">Mark as collected</button>
                </form>
            @endif

            @if($order->access_token && $order->status !== \App\Models\Order::PENDING)
                <a href="{{ $order->statusUrl() }}" target="_blank" rel="noopener" class="block text-center text-xs text-brand-green hover:underline">
                    Customer's order page →
                </a>
            @endif

            @if($order->stripe_payment_intent && auth()->user()->isOwner())
                <a href="https://dashboard.stripe.com/payments/{{ $order->stripe_payment_intent }}" target="_blank" rel="noopener" class="block text-center text-xs text-brand-green hover:underline">
                    View payment / refund in Stripe →
                </a>
            @endif

            <div class="bg-white ring-1 ring-sand rounded-xl p-4 text-sm">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-soft mb-2">History</h2>
                <ol class="space-y-2">
                    @foreach($order->events as $event)
                        <li>
                            <div>{{ $event->note ?? $event->to_status }}</div>
                            <div class="text-xs text-ink-soft">{{ $event->created_at?->timezone('America/Chicago')->format('M j, g:ia') }} · {{ $event->actor }}</div>
                        </li>
                    @endforeach
                </ol>
            </div>

            @if($order->problems->isNotEmpty())
                <div class="bg-white ring-1 ring-brand-red/30 rounded-xl p-4 text-sm">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-brand-red mb-2">Problems</h2>
                    <ol class="space-y-2">
                        @foreach($order->problems as $problem)
                            <li>
                                <div>{{ $problem->message }}</div>
                                <div class="text-xs text-ink-soft">{{ $problem->created_at?->timezone('America/Chicago')->format('M j, g:ia') }} Kansas time · {{ $problem->categoryLabel() }}</div>
                            </li>
                        @endforeach
                    </ol>
                    <a href="{{ route('admin.activity.index', ['q' => $order->number]) }}" class="mt-3 inline-block text-xs text-brand-green hover:underline">All activity for this order →</a>
                </div>
            @endif
        </div>
    </div>
@endsection
