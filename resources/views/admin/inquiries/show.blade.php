@extends('admin.layout')

@section('title', $inquiry->reference())

@php
    // Staff reply to the customer's own WhatsApp, not the store's.
    $phone = preg_replace('/\D/', '', (string) $inquiry->phone);

    // Every field the customer could have filled in, blank or not, so staff
    // can see at a glance what was and wasn't given.
    $details = [
        'Name'             => $inquiry->name,
        'Email'            => $inquiry->email,
        'Phone'            => $inquiry->phone,
        'Company'          => $inquiry->company,
        'Delivery to'      => $inquiry->destination,
        'Product asked about' => $inquiry->product,
        'Quantity'         => $inquiry->quantity,
        'Form'             => $inquiry->typeLabel(),
        'Received'         => $inquiry->created_at?->timezone('America/Chicago')->format('l, M j, Y \a\t g:ia'),
        'Status'           => $inquiry->handled_at ? 'Handled on '.$inquiry->handled_at->timezone('America/Chicago')->format('M j, Y g:ia') : 'Open',
    ];
@endphp

@section('content')
    <a href="{{ route('admin.inquiries.index') }}" class="text-sm text-brand-green hover:underline">← All quote requests</a>

    <div class="mt-3 mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-display text-2xl text-ink">{{ $inquiry->reference() }} — {{ $inquiry->name }}</h1>
        <span class="rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-sand {{ $inquiry->handled_at ? 'bg-sand text-ink-soft' : 'bg-brand-green/10 text-brand-green-dark' }}">
            {{ $inquiry->handled_at ? 'Handled' : 'Open' }}
        </span>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white ring-1 ring-sand rounded-xl">
                <h2 class="px-4 pt-4 text-xs font-semibold uppercase tracking-wider text-ink-soft">Details</h2>
                <dl class="divide-y divide-sand text-sm">
                    @foreach($details as $label => $value)
                        <div class="px-4 py-2.5 grid sm:grid-cols-3 gap-1 sm:gap-4">
                            <dt class="text-ink-soft">{{ $label }}</dt>
                            <dd class="sm:col-span-2 break-words">
                                @if(blank($value))
                                    <span class="text-ink-soft/60">—</span>
                                @elseif($label === 'Email')
                                    <a href="mailto:{{ $value }}" class="text-brand-green hover:underline">{{ $value }}</a>
                                @elseif($label === 'Phone')
                                    <a href="tel:{{ $value }}" class="text-brand-green hover:underline">{{ $value }}</a>
                                @else
                                    {{ $value }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            @if($inquiry->items)
                <div class="bg-white ring-1 ring-sand rounded-xl overflow-x-auto">
                    <h2 class="px-4 pt-4 text-xs font-semibold uppercase tracking-wider text-ink-soft">
                        Products on the list ({{ count($inquiry->items) }} · {{ collect($inquiry->items)->sum('qty') }} units)
                    </h2>
                    <table class="w-full text-sm mt-2">
                        <thead class="bg-cream text-left text-xs uppercase tracking-wider text-ink-soft">
                            <tr><th class="px-4 py-3">Product</th><th class="px-4 py-3">Size</th><th class="px-4 py-3 text-right">Qty</th></tr>
                        </thead>
                        <tbody class="divide-y divide-sand">
                            @foreach($inquiry->items as $item)
                                <tr>
                                    <td class="px-4 py-2">
                                        <a href="{{ route('product.show', $item['slug']) }}" target="_blank" class="hover:underline">{{ $item['name'] }}</a>
                                        @if(! empty($item['brand']))<div class="text-xs text-ink-soft">{{ $item['brand'] }}</div>@endif
                                    </td>
                                    <td class="px-4 py-2 text-ink-soft">{{ $item['weight'] ?? '' }}</td>
                                    <td class="px-4 py-2 text-right font-semibold">{{ $item['qty'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="bg-white ring-1 ring-sand rounded-xl p-4 text-sm">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-soft mb-2">Message</h2>
                <div class="whitespace-pre-line break-words">{{ $inquiry->message ?: '—' }}</div>
            </div>
        </div>

        <div class="space-y-3">
            @if($phone)
                <a href="https://wa.me/{{ $phone }}?text={{ rawurlencode('Hello '.$inquiry->name.', thank you for your quote request '.$inquiry->reference().' at Global Market.') }}"
                   target="_blank" rel="noopener" class="block text-center rounded-full bg-[#25D366] hover:bg-[#1ebe5b] text-white font-semibold text-xs py-2.5">
                    Reply on WhatsApp
                </a>
            @endif

            @if($inquiry->email)
                <a href="mailto:{{ $inquiry->email }}?subject={{ rawurlencode('Your request '.$inquiry->reference().' — Global Market') }}"
                   class="btn-ghost block text-center w-full !py-2 text-xs">
                    Reply by email
                </a>
            @elseif($inquiry->type === 'whatsapp')
                <p class="text-xs text-ink-soft bg-cream rounded-lg p-3">Ordered on WhatsApp: find the chat that starts with <strong>{{ $inquiry->reference() }}</strong> in the store's WhatsApp and reply there.</p>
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
