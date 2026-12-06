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
                <div class="pt-2 text-ink-soft">Pickup at Global Market</div>
            </div>

            @if($order->canMoveTo(\App\Models\Order::COLLECTED))
                <form method="POST" action="{{ route('admin.orders.collected', $order) }}" onsubmit="return confirm('Mark {{ $order->number }} as collected?')">
                    @csrf
                    <button class="btn-primary w-full !py-2 text-xs">Mark as collected</button>
                </form>
            @endif

            @if($order->stripe_payment_intent)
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
                            <div class="text-xs text-ink-soft">{{ $event->created_at?->format('M j, g:ia') }} · {{ $event->actor }}</div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
@endsection
