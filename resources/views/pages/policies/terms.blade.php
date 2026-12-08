@extends('pages.policies.layout')

@php($store = config('store'))

@section('title', 'Terms of Service — Global Market')
@section('meta_description', 'The terms that apply when you use the Global Market website and place an order.')
@section('heading', 'Terms of service')

@section('policy')
<p>
    These terms apply when you use this website or buy from it. The website is run by
    <strong>{{ $store['legal_name'] }}</strong>, trading as {{ $store['trading_name'] }}, {{ $store['address'] }}.
    By using the site or placing an order you agree to these terms. Please also read our
    <a href="{{ route('policies.refunds') }}">refunds &amp; returns</a>,
    <a href="{{ route('policies.pickup') }}">pickup &amp; delivery</a> and
    <a href="{{ route('policies.privacy') }}">privacy</a> policies, which form part of these terms.
</p>

<h2>Products and information</h2>
<ul>
    <li>We describe and photograph our products as accurately as we can. Manufacturers sometimes change their packaging, sizes or recipes, so what you receive may look slightly different from the picture.</li>
    <li><strong>Always read the label on the product itself</strong> for ingredients, allergens, nutrition information and storage instructions before eating it. The label is the definitive source, not this website.</li>
    <li>Product availability changes. An item shown on the site may be out of stock in the shop.</li>
</ul>

<h2>Prices and payment</h2>
<ul>
    <li>Prices are shown in US dollars. Applicable sales tax is shown at checkout.</li>
    <li>Prices can change at any time, but a change won't affect an order you have already paid for.</li>
    <li>If a price on the website is clearly wrong because of a mistake, we'll contact you before going ahead. You can then pay the correct price or cancel for a full refund.</li>
    <li>Payment is taken securely by Stripe when you place your order.</li>
</ul>

<h2>Your order</h2>
<ul>
    <li>Your order is accepted once your payment succeeds and we send you a confirmation.</li>
    <li>If we can't supply an item, we'll let you know and refund it or offer a replacement, as set out in our <a href="{{ route('policies.refunds') }}">refunds policy</a>.</li>
    <li>We may limit quantities, and we may cancel and refund an order we believe is fraudulent.</li>
</ul>

<h2>Quote requests</h2>
<p>
    A quote request, wholesale inquiry or message sent through the website is a request for information, not an
    order. Nothing is charged, and prices or availability we give in reply are confirmed only when we agree an
    order with you.
</p>

<h2>Using the website</h2>
<ul>
    <li>Please don't misuse the site: for example, by trying to access parts of it that aren't meant for you, interfering with how it works, or sending spam through its forms.</li>
    <li>The text, photographs and design of this website belong to us or to the brands whose products we sell. Please don't copy them for commercial use without our permission.</li>
    <li>Links to other websites are for convenience; we aren't responsible for their content.</li>
</ul>

<h2>Our responsibility to you</h2>
<p>
    We are responsible for providing the products you order as described, and for any loss caused by our
    negligence. To the extent the law allows, we are not responsible for losses that weren't foreseeable, for
    business losses, or for problems caused by events outside our reasonable control. Nothing in these terms
    limits any rights you have by law that can't be limited.
</p>

<h2>Law</h2>
<p>These terms are governed by the laws of the State of Kansas and of the United States.</p>

<h2>Changes and contact</h2>
<p>
    We may update these terms; the date at the top of this page shows when they last changed. The terms in force
    when you place an order are the ones that apply to it. Questions? Email
    <a href="mailto:{{ $store['email'] }}">{{ $store['email'] }}</a> or call
    <a href="tel:{{ preg_replace('/[^\d+]/', '', $store['phone']) }}">{{ $store['phone'] }}</a>.
</p>
@endsection
