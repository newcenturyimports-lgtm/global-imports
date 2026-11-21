@extends('admin.layout')

@section('title', $category->exists ? 'Edit category' : 'Add category')

@section('content')
    <h1 class="font-display text-2xl text-ink mb-6">{{ $category->exists ? 'Edit — '.$category->name : 'Add category' }}</h1>

    <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if($category->exists) @method('PUT') @endif

        <div class="bg-white ring-1 ring-sand rounded-xl p-6 space-y-5">
            <div class="grid sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Name</label>
                    <input type="text" name="name" value="{{ old('name', $category->name) }}" required class="w-full rounded-lg border-sand text-sm">
                    @error('name') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Slug (optional)</label>
                    <input type="text" name="slug" value="{{ old('slug', $category->slug) }}" placeholder="auto-generated" class="w-full rounded-lg border-sand text-sm">
                    @error('slug') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Icon (used elsewhere in the UI, optional)</label>
                <input type="text" name="icon" value="{{ old('icon', $category->icon) }}" placeholder="e.g. wheat" class="w-full rounded-lg border-sand text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Blurb</label>
                <textarea name="blurb" rows="2" class="w-full rounded-lg border-sand text-sm">{{ old('blurb', $category->blurb) }}</textarea>
            </div>
        </div>

        <div class="mt-6 flex gap-3">
            <button type="submit" class="btn-primary !px-5">{{ $category->exists ? 'Save changes' : 'Create category' }}</button>
            <a href="{{ route('admin.categories.index') }}" class="btn-ghost !px-5">Cancel</a>
        </div>
    </form>
@endsection
