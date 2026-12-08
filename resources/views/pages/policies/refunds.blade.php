@extends('pages.policies.layout')

@php($store = config('store'))

@section('title', 'Refunds & Returns — Global Market')
@section('meta_description', 'How returns, refunds and problems with an order work at Global Market in Overland Park, Kansas.')
@section('heading', 'Refunds & returns')

@section('policy')
<p>
    We want every order from {{ $store['trading_name'] }} to be right. If something isn't, tell us and we'll fix it.
    This policy covers purchases made on this website and paid online. Purchases made at the till in our shop
    follow the same rules.
</p>

<h2>Something wrong with your order</h2>
<p>
    If an item is <strong>damaged, spoiled, past its best-before date, or not what you ordered</strong>, or an item is
    missing, contact us and we will replace it or refund it in full. You won't need to pay anything to have this
    put right.
</p>
<ul>
    <li>For <strong>fresh, chilled or frozen items</strong>, please tell us within {{ $store['perishable_report_hours'] }} hours of collecting your order.</li>
    <li>For everything else, please tell us within {{ $store['return_days'] }} days.</li>
    <li>A photo of the problem, and your order number, helps us sort it out quickly.</li>
</ul>

<h2>Changed your mind</h2>
<p>
    You can return <strong>unopened, non-perishable items</strong> in their original condition within
    {{ $store['return_days'] }} days of collecting them, with your order number or receipt. Bring them to the shop and
    we'll refund the item price.
</p>
<p>For food safety reasons we can't accept change-of-mind returns of:</p>
<ul>
    <li>opened or partly used items;</li>
    <li>fresh produce, and chilled or frozen items;</li>
    <li>items that have been stored by you outside our shop where we can't confirm their condition, such as food that needs refrigeration.</li>
</ul>

<h2>Cancelling an order</h2>
<p>
    You can cancel a paid order at any time before you collect it by contacting us with your order number. We'll
    refund it in full. If you don't collect a paid order within {{ $store['pickup_hold_days'] }} days, we'll contact you, and
    if we can't reach you we'll cancel it and refund you in full.
</p>
<p>
    If we can't supply an item you've paid for, for example because it has sold out, we'll tell you and refund
    that item, or offer you a replacement if you'd prefer.
</p>

<h2>How refunds are paid</h2>
<p>
    Refunds go back to the card or payment method you used. We process them as soon as we've agreed the refund,
    and they usually appear on your statement within {{ $store['refund_business_days'] }} business days, depending on your bank.
    We don't charge any fee for a refund.
</p>

<h2>Quotes and wholesale orders</h2>
<p>
    A quote request is not an order and nothing is charged for it. Wholesale and bulk orders arranged with our
    team are covered by the terms we agree with you for that order.
</p>

<h2>Contact us</h2>
<p>
    Call <a href="tel:{{ preg_replace('/[^\d+]/', '', $store['phone']) }}">{{ $store['phone'] }}</a>, email
    <a href="mailto:{{ $store['email'] }}">{{ $store['email'] }}</a>, or visit us at {{ $store['address'] }},
    {{ $store['hours'] }}.
</p>
<p>This policy doesn't affect any rights you have under the law.</p>
@endsection
