@extends('admin.layout')

@section('title', 'Products')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="font-display text-2xl text-ink">Products <span class="text-ink-soft text-base">({{ $products->total() }})</span></h1>
        <a href="{{ route('admin.products.create') }}" class="btn-primary !px-4 !py-2 text-xs">+ Add product</a>
    </div>

    <form method="GET" class="bg-white ring-1 ring-sand rounded-xl p-4 mb-6 flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[160px]">
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Product name…" class="w-full rounded-lg border-sand text-sm">
        </div>
        <div class="min-w-[160px]">
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">Brand</label>
            <select name="brand" class="w-full rounded-lg border-sand text-sm">
                <option value="">All</option>
                @foreach($brands as $b)
                    <option value="{{ $b->slug }}" @selected(($filters['brand'] ?? '') === $b->slug)>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="min-w-[160px]">
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">Category</label>
            <select name="category" class="w-full rounded-lg border-sand text-sm">
                <option value="">All</option>
                @foreach($categories as $c)
                    <option value="{{ $c->slug }}" @selected(($filters['category'] ?? '') === $c->slug)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-ghost !px-4 !py-2 text-xs">Filter</button>
    </form>

    <div class="bg-white ring-1 ring-sand rounded-xl overflow-x-auto">
        <table class="w-full text-sm min-w-[640px]">
            <thead class="bg-cream text-left text-xs uppercase tracking-wider text-ink-soft">
                <tr>
                    <th class="px-4 py-3">Photo</th>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Brand</th>
                    <th class="px-4 py-3">Category</th>
                    <th class="px-4 py-3">Price</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand">
                @forelse($products as $product)
                    <tr>
                        <td class="px-4 py-2">
                            @if($product->image && file_exists(public_path('images/products/'.$product->image)))
                                <img src="{{ asset('images/products/'.$product->image) }}" class="w-10 h-10 object-contain bg-white rounded ring-1 ring-sand">
                            @else
                                <div class="w-10 h-10 rounded bg-sand/50"></div>
                            @endif
                        </td>
                        <td class="px-4 py-2 font-medium">{{ $product->name }}</td>
                        <td class="px-4 py-2 text-ink-soft">{{ $product->brand }}</td>
                        <td class="px-4 py-2 text-ink-soft">{{ $product->category }}</td>
                        <td class="px-4 py-2 text-ink-soft">{{ $product->price ? '$'.$product->price : '—' }}</td>
                        <td class="px-4 py-2 text-right whitespace-nowrap">
                            <a href="{{ route('admin.products.edit', $product) }}" class="text-brand-green hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="inline" onsubmit="return confirm('Delete {{ $product->name }}?')">
                                @csrf @method('DELETE')
                                <button class="text-brand-red hover:underline ml-3">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-ink-soft">No products match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $products->links() }}</div>
@endsection
