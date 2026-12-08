@extends('pages.policies.layout')

@php($store = config('store'))

@section('title', 'Privacy Policy — Global Market')
@section('meta_description', 'What personal information Global Market collects on this website, why, and the choices you have.')
@section('heading', 'Privacy policy')

@section('policy')
<p>
    This website is run by <strong>{{ $store['legal_name'] }}</strong>, which trades as {{ $store['trading_name'] }}, at
    {{ $store['address'] }} ("we", "us"). This policy explains what personal information we collect through the
    website, what we use it for, and the choices you have.
</p>

<h2>What we collect</h2>
<ul>
    <li><strong>When you order or pay:</strong> your name, email address, phone number, the products you order and the amounts paid.</li>
    <li><strong>When you send a quote request, wholesale inquiry or message:</strong> your name, email, phone number, company and delivery location if you give them, the products and quantities you ask about, and your message.</li>
    <li><strong>When you browse:</strong> like any website, our server records technical details such as your IP address, browser type and the pages requested, in order to run and protect the site.</li>
</ul>
<p>
    <strong>Card details:</strong> payments are handled by <strong>Stripe</strong>. Your card number is entered on
    Stripe's secure payment page and is never sent to or stored by us. Stripe tells us whether a payment succeeded
    and gives us basic details such as the last four digits of the card.
</p>

<h2>How we use it</h2>
<ul>
    <li>to process, prepare and hand over your order, and to take payment;</li>
    <li>to reply to your quote requests, inquiries and messages;</li>
    <li>to send you emails about your order or request, such as confirmations and pickup updates;</li>
    <li>to handle refunds, returns and complaints;</li>
    <li>to keep accounting and tax records we are required by law to keep;</li>
    <li>to keep the website secure and prevent fraud.</li>
</ul>
<p>
    We do <strong>not</strong> sell your personal information, and we don't send you marketing emails unless you
    have asked us to.
</p>

<h2>Who we share it with</h2>
<p>We only share information with the services we need to run the shop:</p>
<ul>
    <li><strong>Stripe</strong>, to take card payments;</li>
    <li>our <strong>web hosting and email providers</strong>, which store the website and deliver our emails;</li>
    <li><strong>WhatsApp</strong> (Meta), only if you choose to send your quote request to us on WhatsApp. WhatsApp's own privacy policy applies to that conversation;</li>
    <li>authorities, if the law requires it.</li>
</ul>

<h2>Cookies and your browser</h2>
<ul>
    <li>We use a small number of <strong>essential cookies</strong> that keep the site working: a session cookie and a security token for forms.</li>
    <li>Your <strong>quote list</strong> is saved in your own browser, not on our servers, until you send it, so it's still there if you close the page.</li>
    <li>The site's fonts are loaded from <strong>Bunny Fonts</strong>, which receives your IP address in order to send them.</li>
    <li>We don't currently use advertising or analytics cookies. If that changes, we'll update this policy first.</li>
</ul>

<h2>How long we keep it</h2>
<p>
    We keep order and payment records for as long as tax and accounting law requires, usually up to seven years.
    Quote requests and messages are kept for as long as they are useful for serving you, and deleted when they no
    longer are.
</p>

<h2>Your choices</h2>
<p>
    You can ask us for a copy of the personal information we hold about you, ask us to correct it, or ask us to
    delete it, unless we have to keep it by law (for example, records of a payment). Email
    <a href="mailto:{{ $store['email'] }}">{{ $store['email'] }}</a> and we'll respond within 30 days.
</p>

<h2>Security</h2>
<p>
    The website uses an encrypted (HTTPS) connection, our admin area is protected by a password, and payment
    details are handled by Stripe. No system is perfectly secure, but we take reasonable steps to protect your
    information.
</p>

<h2>Children</h2>
<p>This website is not aimed at children under 13, and we don't knowingly collect their information.</p>

<h2>Changes</h2>
<p>
    If we change this policy we'll update the date at the top of this page. Significant changes will also be
    shown on the website.
</p>

<h2>Contact</h2>
<p>
    {{ $store['legal_name'] }}, {{ $store['address'] }} ·
    <a href="mailto:{{ $store['email'] }}">{{ $store['email'] }}</a> ·
    <a href="tel:{{ preg_replace('/[^\d+]/', '', $store['phone']) }}">{{ $store['phone'] }}</a>
</p>
@endsection
