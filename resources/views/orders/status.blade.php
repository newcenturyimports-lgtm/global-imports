@extends('layouts.app')

@section('title', 'Order '.$order->number.' — Global Market')
@section('noindex', true)

@php
    $steps = $order->customerSteps();
    $live = $order->tracking_url && $order->status === \App\Models\Order::PAID
        && ! in_array($order->delivery_status, \App\Services\UberDirect::FINISHED, true);
    $stopped = in_array($order->status, [\App\Models\Order::FAILED, \App\Models\Order::CANCELLED, \App\Models\Order::REFUNDED], true);
@endphp

{{-- While a courier is out, keep the page current without the customer reloading. --}}
@if($live || $order->status === \App\Models\Order::PENDING)
    @push('head')<meta http-equiv="refresh" content="60">@endpush
@endif

@section('content')

<section class="container-x py-12 lg:py-16">
    <div class="max-w-2xl mx-auto">
        <p class="text-xs uppercase tracking-widest text-ink-soft">Order {{ $order->number }}</p>
        <h1 class="mt-2 font-display text-3xl sm:text-4xl text-ink text-balance">{{ $order->customerHeadline() }}</h1>

        @unless($stopped)
            <ol class="mt-8 grid grid-cols-3 gap-2">
                @foreach($steps as $i => $step)
                    <li class="text-center">
                        <div class="h-1.5 rounded-full {{ $step['done'] ? 'bg-brand-green' : 'bg-sand' }}"></div>
                        <div class="mt-2 text-xs sm:text-sm {{ $step['done'] ? 'text-ink font-semibold' : 'text-ink-soft' }}">
                            @if($step['done'])<span aria-hidden="true">✓ </span>@endif{{ $step['label'] }}
                        </div>
                    </li>
                @endforeach
            </ol>
        @endunless

        <div class="mt-8 rounded-3xl bg-white ring-1 ring-sand p-5 sm:p-7 text-sm text-ink-soft space-y-3">
            @if($live)
                <a href="{{ $order->tracking_url }}" target="_blank" rel="noopener" class="btn-primary w-full sm:w-auto">Track the courier live</a>
            @endif

            @if($order->isDelivery())
                <p><strong class="text-ink">Delivery to</strong><br>{{ $order->deliveryAddressLine() }}</p>
                @if(! $stopped && $order->status !== \App\Models\Order::DELIVERED)
                    <p>The courier will call or text {{ $order->phone }} if they need directions. Deliveries go out while the shop is open, {{ config('store.hours') }}.</p>
                @endif
            @else
                <p><strong class="text-ink">Pickup at Global Market</strong><br>{{ config('store.address') }}<br>{{ config('store.hours') }}</p>
                @if($order->ready_at && $order->status === \App\Models\Order::PAID)
                    <p>Give your name or order number at the counter. We'll hold it for {{ config('store.pickup_hold_days') }} days.</p>
                @elseif($order->status === \App\Models\Order::PAID)
                    <p>We'll email {{ $order->email }} as soon as it's ready.</p>
                @endif
            @endif

            @if($stopped)
                <p>If you have a question about this order, reply to any of our emails or call <a href="tel:{{ config('store.pickup.phone') }}" class="text-brand-green hover:underline">{{ config('store.phone') }}</a>.</p>
            @endif
        </div>

        <div class="mt-6 rounded-3xl bg-white ring-1 ring-sand p-5 sm:p-7">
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
                @if($order->tax_cents)
                    <div class="flex justify-between gap-4 py-2.5">
                        <span class="text-ink">Tax</span>
                        <span class="shrink-0">{{ \App\Models\Order::money($order->tax_cents) }}</span>
                    </div>
                @endif
                <div class="flex justify-between gap-4 pt-3 font-semibold">
                    <span>Total</span>
                    <span>{{ \App\Models\Order::money($order->total_cents) }}</span>
                </div>
            </div>
        </div>

        <p class="mt-6 text-center text-sm text-ink-soft">
            Questions? Call <a href="tel:{{ config('store.pickup.phone') }}" class="text-brand-green hover:underline">{{ config('store.phone') }}</a>
            or reply to your order email.
        </p>
    </div>
</section>

@endsection
