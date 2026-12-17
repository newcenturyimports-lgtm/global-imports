@extends('admin.layout')

@section('title', 'Activity')

@php
    $tone = fn ($level) => match ($level) {
        'error'   => 'bg-brand-red text-white',
        'warning' => 'bg-amber-100 text-amber-900',
        default   => 'bg-brand-green/10 text-brand-green-dark',
    };
    $levelLabel = ['error' => 'Error', 'warning' => 'Problem', 'info' => 'OK'];
    $labels = [
        'at' => 'Where in the code', 'trace' => 'Called from', 'code' => 'Code', 'decline_code' => 'Bank decline code',
        'card' => 'Card', 'source' => 'Script', 'page' => 'Page', 'browser' => 'Browser', 'fields' => 'Fields',
        'http' => 'HTTP status', 'area' => 'Delivery area', 'items' => 'Items', 'total' => 'Total', 'fulfilment' => 'Fulfilment',
        'to' => 'To', 'stripe_event' => 'Stripe event', 'status' => 'Status',
    ];
@endphp

@section('content')
    <div class="flex flex-wrap items-baseline justify-between gap-2 mb-2">
        <h1 class="font-display text-2xl text-ink">Activity <span class="text-ink-soft text-base">({{ $events->total() }})</span></h1>
        <span class="text-xs text-ink-soft">Times are Kansas time · kept for {{ \App\Models\SiteEvent::KEEP_DAYS }} days</span>
    </div>
    <p class="text-sm text-ink-soft mb-6">Checkouts, payments, deliveries and emails, and anything that went wrong for a shopper, newest first.</p>

    <form method="GET" class="bg-white ring-1 ring-sand rounded-xl p-4 mb-6 flex flex-wrap gap-3 items-end">
        <div class="min-w-[150px]">
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">Show</label>
            <select name="show" class="w-full rounded-lg border-sand text-sm">
                <option value="">Everything</option>
                <option value="problems" @selected(($filters['show'] ?? '') === 'problems')>Problems and errors</option>
                <option value="errors" @selected(($filters['show'] ?? '') === 'errors')>Errors only</option>
            </select>
        </div>
        <div class="min-w-[150px]">
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">Area</label>
            <select name="category" class="w-full rounded-lg border-sand text-sm">
                <option value="">All areas</option>
                @foreach(\App\Models\SiteEvent::CATEGORIES as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['category'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-[160px]">
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Order number, words in the message…" class="w-full rounded-lg border-sand text-sm">
        </div>
        <button type="submit" class="btn-ghost !px-4 !py-2 text-xs">Filter</button>
    </form>

    <div class="bg-white ring-1 ring-sand rounded-xl divide-y divide-sand">
        @forelse($events as $event)
            @php($at = $event->created_at?->timezone('America/Chicago'))
            <div class="p-4 text-sm" x-data="{ open: false }">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $tone($event->level) }}">{{ $levelLabel[$event->level] ?? $event->level }}</span>
                    <span class="text-xs font-semibold uppercase tracking-wider text-ink-soft">{{ $event->categoryLabel() }}</span>
                    @if($event->order)
                        <a href="{{ route('admin.orders.show', $event->order_id) }}" class="text-xs font-semibold text-brand-green hover:underline">{{ $event->order->number }}</a>
                    @endif
                    <span class="ml-auto text-xs text-ink-soft whitespace-nowrap" title="{{ $at?->format('M j, Y g:i:sa T') }}">{{ $at?->format('M j, g:ia') }} · {{ $event->created_at?->diffForHumans() }}</span>
                </div>

                <p class="mt-2 text-ink break-words">{{ $event->message }}</p>

                @if($event->context || $event->url)
                    <button type="button" @click="open = !open" class="mt-2 text-xs text-brand-green hover:underline" x-text="open ? 'Hide details' : 'Details'">Details</button>
                    <dl x-show="open" x-cloak class="mt-2 grid sm:grid-cols-[10rem_1fr] gap-x-4 gap-y-1 text-xs bg-cream rounded-lg p-3">
                        @foreach($event->context ?? [] as $key => $value)
                            <dt class="text-ink-soft">{{ $labels[$key] ?? ucfirst(str_replace('_', ' ', $key)) }}</dt>
                            <dd class="text-ink break-all">
                                @if(is_array($value))
                                    @foreach($value as $line)<div>{{ is_array($line) ? json_encode($line) : $line }}</div>@endforeach
                                @else
                                    {{ is_bool($value) ? ($value ? 'yes' : 'no') : $value }}
                                @endif
                            </dd>
                        @endforeach
                        @if($event->url)
                            <dt class="text-ink-soft">Request</dt><dd class="text-ink break-all">{{ $event->url }}</dd>
                        @endif
                        @if($event->ip)
                            <dt class="text-ink-soft">Visitor IP</dt><dd class="text-ink">{{ $event->ip }}</dd>
                        @endif
                    </dl>
                @endif
            </div>
        @empty
            <p class="px-4 py-10 text-center text-ink-soft">Nothing logged yet.</p>
        @endforelse
    </div>

    <div class="mt-6">{{ $events->links() }}</div>
@endsection
