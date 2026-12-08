@extends('admin.layout')

@section('title', $inquiry->reference())

@php
    // Staff reply to the customer's own WhatsApp, not the store's.
    $phone = preg_replace('/\D/', '', (string) $inquiry->phone);
@endphp

@section('content')
    <a href="{{ route('admin.inquiries.index') }}" class="text-sm text-brand-green hover:underline">← All quote requests</a>

    <div class="mt-3 mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-display text-2xl text-ink">{{ $inquiry->reference() }} — {{ $inquiry->name }}</h1>
        <span class="rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-sand {{ $inquiry->handled_at ? 'bg-sand text-ink-soft' : 'bg-brand-green/10 text-brand-green-dark' }}">
            {{ $inquiry->handled_at ? 'Handled '.$inquiry->handled_at->format('M j') : 'Open' }}
        </span>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            @if($inquiry->items)
                <div class="bg-white ring-1 ring-sand rounded-xl overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-cream text-left text-xs uppercase tracking-wider text-ink-soft">
                            <tr><th class="px-4 py-3">Product</th><th class="px-4 py-3 text-right">Qty</th></tr>
                        </thead>
                        <tbody class="divide-y divide-sand">
                            @foreach($inquiry->items as $item)
                                <tr>
                                    <td class="px-4 py-2">
                                        <a href="{{ route('product.show', $item['slug']) }}" target="_blank" class="hover:underline">{{ $item['name'] }}</a>
                                        <div class="text-xs text-ink-soft">{{ $item['brand'] ?? '' }}{{ ! empty($item['weight']) ? ' · '.$item['weight'] : '' }}</div>
                                    </td>
                                    <td class="px-4 py-2 text-right font-semibold">{{ $item['qty'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @elseif($inquiry->product)
                <div class="bg-white ring-1 ring-sand rounded-xl p-4 text-sm">
                    <span class="font-medium">{{ $inquiry->product }}</span>
                    @if($inquiry->quantity)<span class="text-ink-soft"> · {{ $inquiry->quantity }}</span>@endif
                </div>
            @endif

            @if($inquiry->message)
                <div class="bg-white ring-1 ring-sand rounded-xl p-4 text-sm whitespace-pre-line">{{ $inquiry->message }}</div>
            @endif
        </div>

        <div class="space-y-4">
            <div class="bg-white ring-1 ring-sand rounded-xl p-4 text-sm space-y-1">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-soft mb-2">Customer</h2>
                <div class="font-medium">{{ $inquiry->name }}</div>
                @if($inquiry->company)<div>{{ $inquiry->company }}</div>@endif
                <div><a href="mailto:{{ $inquiry->email }}" class="text-brand-green hover:underline">{{ $inquiry->email }}</a></div>
                @if($inquiry->phone)<div><a href="tel:{{ $inquiry->phone }}" class="text-brand-green hover:underline">{{ $inquiry->phone }}</a></div>@endif
                @if($inquiry->destination)<div class="pt-2 text-ink-soft">Delivery: {{ $inquiry->destination }}</div>@endif
                <div class="pt-2 text-xs text-ink-soft">Received {{ $inquiry->created_at?->format('M j, Y g:ia') }}</div>
            </div>

            @if($phone)
                <a href="https://wa.me/{{ $phone }}?text={{ rawurlencode('Hello '.$inquiry->name.', thank you for your quote request '.$inquiry->reference().' at Global Market.') }}"
                   target="_blank" rel="noopener" class="block text-center rounded-full bg-[#25D366] hover:bg-[#1ebe5b] text-white font-semibold text-xs py-2.5">
                    Reply on WhatsApp
                </a>
            @endif

            <form method="POST" action="{{ route('admin.inquiries.handled', $inquiry) }}">
                @csrf
                <button class="{{ $inquiry->handled_at ? 'btn-ghost' : 'btn-primary' }} w-full !py-2 text-xs">
                    {{ $inquiry->handled_at ? 'Move back to open' : 'Mark as handled' }}
                </button>
            </form>
        </div>
    </div>
@endsection
