@extends('admin.layout')

@section('title', $brand->exists ? 'Edit brand' : 'Add brand')

@section('content')
    <h1 class="font-display text-2xl text-ink mb-6">{{ $brand->exists ? 'Edit — '.$brand->name : 'Add brand' }}</h1>

    <form method="POST" action="{{ $brand->exists ? route('admin.brands.update', $brand) : route('admin.brands.store') }}">
        @csrf
        @if($brand->exists) @method('PUT') @endif

        <div class="bg-white ring-1 ring-sand rounded-xl p-6 space-y-5">
            <div class="grid sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Name</label>
                    <input type="text" name="name" value="{{ old('name', $brand->name) }}" required class="w-full rounded-lg border-sand text-sm">
                    @error('name') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Slug (optional)</label>
                    <input type="text" name="slug" value="{{ old('slug', $brand->slug) }}" placeholder="auto-generated" class="w-full rounded-lg border-sand text-sm">
                    @error('slug') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Country</label>
                <input type="text" name="country" value="{{ old('country', $brand->country) }}" class="w-full rounded-lg border-sand text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Blurb</label>
                <textarea name="blurb" rows="2" class="w-full rounded-lg border-sand text-sm">{{ old('blurb', $brand->blurb) }}</textarea>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="house" value="1" @checked(old('house', $brand->house)) class="rounded border-sand text-brand-green focus:ring-brand-green">
                This is our own house brand
            </label>
        </div>

        <div class="mt-6 flex gap-3">
            <button type="submit" class="btn-primary !px-5">{{ $brand->exists ? 'Save changes' : 'Create brand' }}</button>
            <a href="{{ route('admin.brands.index') }}" class="btn-ghost !px-5">Cancel</a>
        </div>
    </form>
@endsection
