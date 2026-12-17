@extends('layouts.app')

@section('title', 'Order '.$order->number.' — Global Market')
@section('noindex', true)

@section('content')

{{-- Stripe sends the customer here straight after paying, usually a moment
     before its webhook reaches us, so "awaiting payment" here just means
     "not confirmed yet". The list is cleared either way: it has been paid for. --}}
<section class="container-x py-20 lg:py-28" x-data x-init="$store.quote.clear()">
    <div class="max-w-2xl mx-auto text-center">
        <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-brand-green text-white mb-8">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
        </div>
        <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl text-ink text-balance">Asante! Your order is in.</h1>
        <p class="mt-3 font-script text-3xl text-brand-red">(Thank you)</p>
        <p class="mt-6 text-lg text-ink-soft">
            Order <strong class="text-ink">{{ $order->number }}</strong>.
            @if($order->status === \App\Models\Order::PAID)
                Payment received — a receipt is on its way to {{ $order->email }}.
            @else
                We're confirming your payment with Stripe; you'll get a receipt by email shortly.
            @endif
            @if($order->isDelivery())
                We'll pack it and send an Uber courier to {{ $order->deliveryAddressLine() }}.
                You'll get a text with a live tracking link when they're on the way.
            @else
                We'll email you when it's ready to pick up at Global Market, 9926 W 87th St, Overland Park.
            @endif
        </p>
        <a href="{{ $order->statusUrl() }}" class="mt-6 btn-ghost inline-flex">Follow your order</a>
        <p class="mt-2 text-xs text-ink-soft">This link is also in your confirmation email.</p>
        @if($order->tracking_url && ! in_array($order->delivery_status, \App\Services\UberDirect::FINISHED, true))
            <a href="{{ $order->tracking_url }}" target="_blank" rel="noopener" class="mt-6 btn-primary inline-flex">Track your delivery</a>
        @endif
    </div>

    <div class="max-w-xl mx-auto mt-10 rounded-3xl bg-white ring-1 ring-sand p-5 sm:p-7">
        <div class="divide-y divide-sand text-sm">
            @foreach($order->items as $item)
                <div class="flex justify-between gap-4 py-2.5">
                    <span class="text-ink">{{ $item->qty }} × {{ $item->name }} <span class="text-ink-soft">{{ $item->weight }}</span></span>
                    <span class="shrink-0">{{ \App\Models\Order::money($item->line_cents) }}</span>
                </div>
            @endforeach
            @if($order->delivery_fee_cents)
                <div class="flex justify-between gap-4 py-2.5">
                    <span class="text-ink">Delivery by Uber</span>
                    <span class="shrink-0">{{ \App\Models\Order::money($order->delivery_fee_cents) }}</span>
                </div>
            @endif
            <div class="flex justify-between gap-4 pt-3 font-semibold">
                <span>Total</span>
                <span>{{ \App\Models\Order::money($order->total_cents) }}</span>
            </div>
        </div>
    </div>

    <div class="kente-divider my-10 max-w-2xl mx-auto rounded-full"></div>
    <div class="flex justify-center">
        <a href="{{ route('home') }}" class="btn-primary">Keep browsing</a>
    </div>
</section>

@endsection
