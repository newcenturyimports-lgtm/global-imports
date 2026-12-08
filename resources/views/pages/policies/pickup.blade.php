@extends('pages.policies.layout')

@php($store = config('store'))

@section('title', 'Pickup & Delivery — Global Market')
@section('meta_description', 'How to collect an online order from Global Market in Overland Park, Kansas, and where we deliver.')
@section('heading', 'Pickup & delivery')

@section('policy')
<h2>Pickup from our shop</h2>
<p>
    Orders paid on this website are collected from our shop:
</p>
<p>
    <strong>{{ $store['trading_name'] }}</strong><br>
    {{ $store['address'] }}<br>
    {{ $store['hours'] }}
</p>
<ol>
    <li>After you pay, you'll get a confirmation email with your order number.</li>
    <li>We pack your order. We'll contact you if anything is out of stock before you come in.</li>
    <li>Come to the shop during opening hours and give your name and order number at the till.</li>
</ol>
<p>
    Pickup is free. If someone else is collecting for you, give them your order number. We hold paid orders for
    {{ $store['pickup_hold_days'] }} days; after that we'll contact you, and if we can't reach you we'll cancel the order and refund
    you in full (see our <a href="{{ route('policies.refunds') }}">refunds &amp; returns policy</a>).
</p>
<p>
    Fresh, chilled and frozen items are kept at the right temperature until you collect them. Please take them
    home promptly.
</p>

<h2>Delivery</h2>
<p>
    We don't offer delivery for website orders yet. We're working on local delivery in the Kansas City area, and
    this page will be updated with areas, fees and timings before it starts.
</p>

<h2>Wholesale and large orders</h2>
<p>
    For wholesale, bulk or out-of-state orders, <a href="{{ route('wholesale') }}">send us a wholesale inquiry</a>
    or a quote request and our team will arrange collection or freight with you directly.
</p>

<h2>Questions</h2>
<p>
    Call <a href="tel:{{ preg_replace('/[^\d+]/', '', $store['phone']) }}">{{ $store['phone'] }}</a> or email
    <a href="mailto:{{ $store['email'] }}">{{ $store['email'] }}</a> with your order number.
</p>
@endsection
