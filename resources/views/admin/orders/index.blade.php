@extends('admin.layout')

@section('title', 'Orders')

@php
    $statuses = [
        \App\Models\Order::PAID      => 'Paid — to prepare',
        \App\Models\Order::COLLECTED => 'Collected',
        \App\Models\Order::REFUNDED  => 'Refunded',
        \App\Models\Order::FAILED    => 'Payment failed',
        \App\Models\Order::CANCELLED => 'Cancelled',
        \App\Models\Order::PENDING   => 'Awaiting payment',
    ];
    $tone = fn ($s) => match ($s) {
        \App\Models\Order::PAID      => 'bg-brand-green/10 text-brand-green-dark',
        \App\Models\Order::COLLECTED => 'bg-sand text-ink-soft',
        \App\Models\Order::FAILED, \App\Models\Order::REFUNDED => 'bg-brand-red/10 text-brand-red',
        default => 'bg-cream text-ink-soft',
    };
@endphp

@push('head')<meta http-equiv="refresh" content="60">@endpush

@section('content')
    <h1 class="font-display text-2xl text-ink mb-2">Orders <span class="text-ink-soft text-base">({{ $orders->total() }})</span></h1>
    <p class="text-sm text-ink-soft mb-6">
        Paid, collected, delivered, refunded and failed orders.
        @if($unpaid)
            <a href="{{ route('admin.orders.index', ['status' => \App\Models\Order::PENDING]) }}" class="text-brand-green hover:underline">{{ $unpaid }} {{ Str::plural('checkout', $unpaid) }} started but not paid →</a>
        @endif
    </p>

    <form method="GET" class="bg-white ring-1 ring-sand rounded-xl p-4 mb-6 flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[160px]">
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Order number, name, email…" class="w-full rounded-lg border-sand text-sm">
        </div>
        <div class="min-w-[160px]">
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">Status</label>
            <select name="status" class="w-full rounded-lg border-sand text-sm">
                <option value="">All except abandoned</option>
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-ghost !px-4 !py-2 text-xs">Filter</button>
    </form>

    <div class="bg-white ring-1 ring-sand rounded-xl overflow-x-auto">
        <table class="w-full text-sm min-w-[640px]">
            <thead class="bg-cream text-left text-xs uppercase tracking-wider text-ink-soft">
                <tr>
                    <th class="px-4 py-3">Order</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Items</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand">
                @forelse($orders as $order)
                    <tr>
                        <td class="px-4 py-2 font-medium"><a href="{{ route('admin.orders.show', $order) }}" class="text-brand-green hover:underline">{{ $order->number }}</a></td>
                        <td class="px-4 py-2">{{ $order->name ?? '—' }}<div class="text-xs text-ink-soft">{{ $order->email }}</div></td>
                        <td class="px-4 py-2 text-ink-soft">{{ $order->items_count }}</td>
                        <td class="px-4 py-2">{{ \App\Models\Order::money($order->total_cents) }}</td>
                        <td class="px-4 py-2"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $tone($order->status) }}">{{ $order->statusLabel() }}</span></td>
                        <td class="px-4 py-2 text-ink-soft whitespace-nowrap">{{ ($order->paid_at ?? $order->created_at)->timezone('America/Chicago')->format('M j, g:ia') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-ink-soft">{{ ($filters['status'] ?? null) ? 'No orders with this status.' : 'No paid orders yet.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $orders->links() }}</div>
@endsection
