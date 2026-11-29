@extends('admin.layout')

@section('title', 'Categories')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="font-display text-2xl text-ink">Categories <span class="text-ink-soft text-base">({{ $categories->count() }})</span></h1>
        <a href="{{ route('admin.categories.create') }}" class="btn-primary !px-4 !py-2 text-xs">+ Add category</a>
    </div>

    <div class="bg-white ring-1 ring-sand rounded-xl overflow-x-auto">
        <table class="w-full text-sm min-w-[480px]">
            <thead class="bg-cream text-left text-xs uppercase tracking-wider text-ink-soft">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Slug</th>
                    <th class="px-4 py-3">Products</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand">
                @foreach($categories as $category)
                    <tr>
                        <td class="px-4 py-2 font-medium">{{ $category->name }}</td>
                        <td class="px-4 py-2 text-ink-soft">{{ $category->slug }}</td>
                        <td class="px-4 py-2 text-ink-soft">{{ $category->products_count }}</td>
                        <td class="px-4 py-2 text-right whitespace-nowrap">
                            <a href="{{ route('admin.categories.edit', $category) }}" class="text-brand-green hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Delete {{ $category->name }}?')">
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
