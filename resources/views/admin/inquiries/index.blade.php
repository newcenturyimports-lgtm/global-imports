@extends('admin.layout')

@section('title', 'Quote requests')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-display text-2xl text-ink">Quote requests <span class="text-ink-soft text-base">({{ $openCount }} open)</span></h1>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.inquiries.test-email') }}">
                @csrf
                <button class="btn-ghost !px-4 !py-2 text-xs">Send test email</button>
            </form>
            <a href="{{ route('admin.inquiries.export', request()->only('show', 'type', 'from', 'to', 'q')) }}" class="btn-ghost !px-4 !py-2 text-xs">
                Download (Excel / CSV)
            </a>
        </div>
    </div>

    <form method="GET" class="bg-white ring-1 ring-sand rounded-xl p-4 mb-6 flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[160px]">
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">Search</label>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Name, email, phone, product, message…" class="w-full rounded-lg border-sand text-sm">
        </div>
        <div class="min-w-[140px]">
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">Form</label>
            <select name="type" class="w-full rounded-lg border-sand text-sm">
                <option value="">Any</option>
                @foreach($types as $type)
                    <option value="{{ $type }}" @selected(request('type') === $type)>{{ (new \App\Models\Inquiry(['type' => $type]))->typeLabel() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">From</label>
            <input type="date" name="from" value="{{ request('from') }}" class="rounded-lg border-sand text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">To</label>
            <input type="date" name="to" value="{{ request('to') }}" class="rounded-lg border-sand text-sm">
        </div>
        <div class="min-w-[160px]">
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">Show</label>
            <select name="show" class="w-full rounded-lg border-sand text-sm">
                <option value="open" @selected($show === 'open')>Open</option>
                <option value="handled" @selected($show === 'handled')>Handled</option>
                <option value="all" @selected($show === 'all')>All</option>
            </select>
        </div>
        <button type="submit" class="btn-ghost !px-4 !py-2 text-xs">Filter</button>
        @if(request()->hasAny(['type', 'from', 'to', 'q']))
            <a href="{{ route('admin.inquiries.index', ['show' => $show]) }}" class="text-xs text-brand-green hover:underline py-2">Clear</a>
        @endif
    </form>

    <div class="bg-white ring-1 ring-sand rounded-xl overflow-x-auto">
        <table class="w-full text-sm min-w-[640px]">
            <thead class="bg-cream text-left text-xs uppercase tracking-wider text-ink-soft">
                <tr>
                    <th class="px-4 py-3">Ref</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Asking about</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Received</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand">
                @forelse($inquiries as $inquiry)
                    <tr onclick="if (! event.target.closest('a')) window.location = '{{ route('admin.inquiries.show', $inquiry) }}'"
                        class="cursor-pointer hover:bg-cream {{ $inquiry->handled_at ? 'text-ink-soft' : '' }}">
                        <td class="px-4 py-2 font-medium"><a href="{{ route('admin.inquiries.show', $inquiry) }}" class="text-brand-green hover:underline">{{ $inquiry->reference() }}</a></td>
                        <td class="px-4 py-2">{{ $inquiry->name }}<div class="text-xs text-ink-soft">{{ $inquiry->phone ?: $inquiry->email }}</div></td>
                        <td class="px-4 py-2">{{ $inquiry->product ?: '—' }}<div class="text-xs text-ink-soft">{{ \Illuminate\Support\Str::limit($inquiry->message, 70) }}</div></td>
                        <td class="px-4 py-2 text-ink-soft">{{ $inquiry->typeLabel() }}</td>
                        <td class="px-4 py-2 text-ink-soft whitespace-nowrap">{{ $inquiry->created_at?->timezone('America/Chicago')->format('M j, g:ia') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-ink-soft">No quote requests here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $inquiries->links() }}</div>
@endsection
