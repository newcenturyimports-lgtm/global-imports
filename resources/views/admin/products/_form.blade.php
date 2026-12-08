@csrf
@if($product->exists) @method('PUT') @endif

<div class="bg-white ring-1 ring-sand rounded-xl p-6 space-y-5">

    <div class="grid sm:grid-cols-2 gap-5">
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Name</label>
            <input type="text" name="name" value="{{ old('name', $product->name) }}" required class="w-full rounded-lg border-sand text-sm">
            @error('name') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Slug (optional — auto from name)</label>
            <input type="text" name="slug" value="{{ old('slug', $product->slug) }}" placeholder="auto-generated" class="w-full rounded-lg border-sand text-sm">
            @error('slug') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid sm:grid-cols-2 gap-5">
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Brand</label>
            <select name="brand" required class="w-full rounded-lg border-sand text-sm">
                <option value="">Select a brand…</option>
                @foreach($brands as $b)
                    <option value="{{ $b->slug }}" @selected(old('brand', $product->brand) === $b->slug)>{{ $b->name }}</option>
                @endforeach
            </select>
            @error('brand') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
            <p class="text-xs text-ink-soft/70 mt-1">Need a new brand? <a href="{{ route('admin.brands.create') }}" class="underline" target="_blank">Add one</a> first.</p>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Category</label>
            <select name="category" required class="w-full rounded-lg border-sand text-sm">
                <option value="">Select a category…</option>
                @foreach($categories as $c)
                    <option value="{{ $c->slug }}" @selected(old('category', $product->category) === $c->slug)>{{ $c->name }}</option>
                @endforeach
            </select>
            @error('category') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid sm:grid-cols-3 gap-5">
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Weight / pack size</label>
            <input type="text" name="weight" value="{{ old('weight', $product->weight) }}" placeholder="e.g. 400 g" class="w-full rounded-lg border-sand text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Origin</label>
            <input type="text" name="origin" value="{{ old('origin', $product->origin) }}" placeholder="e.g. Kenya" class="w-full rounded-lg border-sand text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Est. retail price ($)</label>
            <input type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price) }}" class="w-full rounded-lg border-sand text-sm">
        </div>
    </div>

    <div>
        <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Short description (shown on product cards)</label>
        <input type="text" name="short" value="{{ old('short', $product->short) }}" maxlength="255" class="w-full rounded-lg border-sand text-sm">
    </div>

    <div>
        <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Full description</label>
        <textarea name="long" rows="3" class="w-full rounded-lg border-sand text-sm">{{ old('long', $product->long) }}</textarea>
    </div>

    <div>
        <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Badges (comma-separated, optional)</label>
        <input type="text" name="badges" value="{{ old('badges', $product->badges ? implode(', ', $product->badges) : '') }}" placeholder="Own brand, Premium Grade" class="w-full rounded-lg border-sand text-sm">
    </div>

    <div class="flex items-center gap-6">
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="featured" value="1" @checked(old('featured', $product->featured)) class="rounded border-sand text-brand-green focus:ring-brand-green">
            Featured on home page
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_new" value="1" @checked(old('is_new', $product->is_new)) class="rounded border-sand text-brand-green focus:ring-brand-green">
            Show on /shop
        </label>
    </div>

    <div>
        <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1.5">Photo</label>
        @if($product->image && file_exists(public_path('images/products/'.$product->image)))
            <img src="{{ asset('images/products/'.$product->image) }}" class="w-24 h-24 object-contain bg-white rounded-lg ring-1 ring-sand mb-2">
        @endif
        <input type="file" name="photo" accept="image/*" class="w-full text-sm">
        <p class="text-xs text-ink-soft/70 mt-1">Uploading a new photo replaces the current one. Leave empty to keep it.</p>
        @if($product->exists)
            <a href="{{ route('admin.photos.index', ['product' => $product->id]) }}" class="inline-block mt-1 text-xs text-brand-green hover:underline">Have a phone photo? Enhance it with AI in the Photo studio →</a>
        @endif
        @error('photo') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
    </div>

</div>

<div class="mt-6 flex gap-3">
    <button type="submit" class="btn-primary !px-5">{{ $product->exists ? 'Save changes' : 'Create product' }}</button>
    <a href="{{ route('admin.products.index') }}" class="btn-ghost !px-5">Cancel</a>
</div>
