@extends('layouts.app')

@section('title', 'Thank you — Global Market')
@section('noindex', true)

@section('content')

{{-- The list lives in the browser, so it is cleared here rather than
     server-side, once the request has actually gone through. --}}
<section class="container-x py-24 lg:py-32" x-data x-init="$store.quote.clear()">
    <div class="max-w-2xl mx-auto text-center">
        <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-brand-green text-white mb-8">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
        </div>
        <h1 class="font-display text-3xl sm:text-4xl lg:text-6xl text-ink text-balance">
            {{ $name ? "Asante, $name!" : 'Asante!' }}
        </h1>
        <p class="mt-3 font-script text-3xl text-brand-red">(Thank you)</p>
        <p class="mt-6 text-lg text-ink-soft">
            Your message has been received. Our team will respond within one business day —
            usually much sooner.
        </p>
        @if($whatsapp)
            {{-- The request is already saved; WhatsApp is how the customer
                 actually reaches the store. Opened for them, with the button
                 as a fallback when the browser or a desktop without WhatsApp
                 gets in the way. --}}
            <div x-data x-init="setTimeout(() => window.location.href = @js($whatsapp), 1200)"
                 class="mt-10 rounded-3xl bg-white ring-1 ring-sand p-6 sm:p-8">
                <p class="font-display text-xl text-ink">One more step — send it on WhatsApp</p>
                <p class="mt-2 text-sm text-ink-soft">Your list is typed out for you. Just press send and we'll reply with prices and availability.</p>
                <a href="{{ $whatsapp }}" class="mt-5 inline-flex items-center gap-2 rounded-full bg-[#25D366] hover:bg-[#1ebe5b] text-white font-semibold px-7 py-3.5">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.3-.4.7-1.2.1-.2 0-.3 0-.5l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6a2.7 2.7 0 0 0 1.8-1.3 2.2 2.2 0 0 0 .2-1.3c-.1-.1-.3-.2-.6-.3Z"/></svg>
                    Send on WhatsApp
                </a>
            </div>
        @endif

        <div class="kente-divider my-10 rounded-full"></div>
        <div class="flex flex-wrap justify-center gap-3">
            <a href="{{ route('home') }}" class="btn-primary">Keep browsing</a>
            <a href="{{ route('home') }}" class="btn-ghost">Back to home</a>
        </div>
    </div>
</section>

@endsection
