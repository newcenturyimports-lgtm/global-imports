@extends('admin.layout')

@section('title', 'Brands')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="font-display text-2xl text-ink">Brands <span class="text-ink-soft text-base">({{ $brands->count() }})</span></h1>
        <a href="{{ route('admin.brands.create') }}" class="btn-primary !px-4 !py-2 text-xs">+ Add brand</a>
    </div>

    <div class="bg-white ring-1 ring-sand rounded-xl overflow-x-auto">
        <table class="w-full text-sm min-w-[560px]">
            <thead class="bg-cream text-left text-xs uppercase tracking-wider text-ink-soft">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Slug</th>
                    <th class="px-4 py-3">Country</th>
                    <th class="px-4 py-3">Products</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand">
                @foreach($brands as $brand)
                    <tr>
                        <td class="px-4 py-2 font-medium">{{ $brand->name }}{{ $brand->house ? ' (house)' : '' }}</td>
                        <td class="px-4 py-2 text-ink-soft">{{ $brand->slug }}</td>
                        <td class="px-4 py-2 text-ink-soft">{{ $brand->country ?? '—' }}</td>
                        <td class="px-4 py-2 text-ink-soft">{{ $brand->products_count }}</td>
                        <td class="px-4 py-2 text-right whitespace-nowrap">
                            <a href="{{ route('admin.brands.edit', $brand) }}" class="text-brand-green hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" class="inline" onsubmit="return confirm('Delete {{ $brand->name }}?')">
                                @csrf @method('DELETE')
                                <button class="text-brand-red hover:underline ml-3">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
