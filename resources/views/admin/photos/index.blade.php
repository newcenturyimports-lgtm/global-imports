@extends('admin.layout')

@section('title', 'Photo studio')

@section('content')
    <h1 class="font-display text-2xl text-ink mb-2">Photo studio</h1>
    <p class="text-sm text-ink-soft mb-6">Take a photo of a product in the shop, let AI turn it into a clean catalogue shot, then approve it. Nothing changes on the website until you approve.</p>

    @unless($configured)
        <div class="mb-6 rounded-xl bg-amber-50 ring-1 ring-amber-200 text-amber-900 px-4 py-3 text-sm">
            AI enhancing is switched off: there's no <code>OPENROUTER_API_KEY</code> in the server <code>.env</code>.
            You can still upload photos and publish them as they are.
        </div>
    @endunless

    {{-- Upload --}}
    <form method="POST" action="{{ route('admin.photos.store') }}" enctype="multipart/form-data"
          x-data="photoUpload({{ $selected ? (int) $selected : 'null' }})" @submit="submitting = true"
          class="bg-white ring-1 ring-sand rounded-xl p-4 sm:p-6 mb-8 grid md:grid-cols-2 gap-6">
        @csrf

        <div class="space-y-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">Product</label>
                <input type="search" x-model="filter" placeholder="Type to find a product…" class="w-full rounded-lg border-sand text-sm mb-2">
                <select name="product_id" x-model="product" required size="6" class="w-full rounded-lg border-sand text-sm">
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" x-show="matches(@js($p->name.' '.$p->weight))">{{ $p->name }}{{ $p->weight ? ' · '.$p->weight : '' }}</option>
                    @endforeach
                </select>
                @error('product_id') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">Background</label>
                <div class="flex flex-wrap gap-4 text-sm">
                    @foreach(\App\Models\PhotoEnhancement::BACKGROUNDS as $value => $label)
                        <label class="inline-flex items-center gap-2"><input type="radio" name="background" value="{{ $value }}" @checked($loop->first)> {{ $label }}</label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">Notes for the AI (optional)</label>
                <textarea name="notes" rows="2" maxlength="1000" placeholder="e.g. the lid is red, not orange" class="w-full rounded-lg border-sand text-sm">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="space-y-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-ink-soft mb-1">Photo</label>
                <label class="flex flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-sand bg-cream/50 hover:bg-cream cursor-pointer aspect-[3/4] max-h-80 overflow-hidden">
                    <template x-if="preview"><img :src="preview" class="w-full h-full object-contain" alt=""></template>
                    <template x-if="! preview">
                        <span class="text-center text-sm text-ink-soft px-6">
                            <span class="block text-3xl mb-1">📷</span>
                            Tap to take a photo or choose one
                        </span>
                    </template>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required class="sr-only" x-ref="file" @change="pick($event)">
                </label>
                <p class="text-xs text-ink-soft mt-1" x-show="note" x-text="note"></p>
                @error('photo') <p class="text-xs text-brand-red mt-1">{{ $message }}</p> @enderror
            </div>

            @if($configured)
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="enhance_now" value="1" checked> Enhance with AI straight away</label>
            @endif

            <button type="submit" class="btn-primary w-full" :disabled="submitting || ! ready">
                <span x-show="! submitting">Upload photo</span>
                <span x-show="submitting" x-cloak>Working… enhancing can take up to 2 minutes</span>
            </button>
        </div>
    </form>

    {{-- List --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <h2 class="font-display text-xl text-ink">Photos</h2>
        <div class="flex gap-2 text-xs">
            @foreach(['open' => 'Waiting for approval', 'done' => 'Approved / rejected', 'all' => 'All'] as $value => $label)
                <a href="{{ route('admin.photos.index', ['show' => $value]) }}"
                   class="rounded-full px-3 py-1.5 ring-1 ring-sand {{ $show === $value ? 'bg-brand-green text-white ring-brand-green' : 'bg-white hover:bg-cream' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
        @forelse($photos as $photo)
            <a href="{{ route('admin.photos.show', $photo) }}" class="bg-white ring-1 ring-sand rounded-xl overflow-hidden hover:ring-brand-green">
                <img src="{{ route('admin.photos.file', [$photo, $photo->enhanced_path ? 'enhanced' : 'original']) }}" loading="lazy" class="w-full aspect-[3/4] object-contain bg-cream" alt="">
                <div class="p-3 text-xs">
                    <div class="font-medium text-ink truncate">{{ $photo->product->name }}</div>
                    <div class="mt-1 flex items-center justify-between text-ink-soft">
                        @include('admin.photos._status', ['status' => $photo->status])
                        <span>{{ $photo->created_at->format('M j') }}</span>
                    </div>
                </div>
            </a>
        @empty
            <p class="col-span-full text-center text-ink-soft py-8">No photos here yet.</p>
        @endforelse
    </div>

    <div class="mt-6">{{ $photos->links() }}</div>

    <script>
        // Phone photos are often 5–12 MB, more than shared hosting accepts.
        // Shrink to a long edge of 2400px in the browser before uploading;
        // that's still twice the size of the final catalogue photo.
        function photoUpload(initialProduct) {
            return {
                product: initialProduct ? String(initialProduct) : '',
                filter: '',
                preview: null,
                note: '',
                ready: false,
                submitting: false,
                matches(label) {
                    return ! this.filter || label.toLowerCase().includes(this.filter.toLowerCase());
                },
                async pick(event) {
                    const file = event.target.files[0];
                    this.ready = false;
                    if (! file) return;
                    this.preview = URL.createObjectURL(file);

                    try {
                        const bitmap = await createImageBitmap(file);
                        const scale = Math.min(1, 2400 / Math.max(bitmap.width, bitmap.height));
                        const canvas = document.createElement('canvas');
                        canvas.width = Math.round(bitmap.width * scale);
                        canvas.height = Math.round(bitmap.height * scale);
                        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
                        const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.9));
                        const transfer = new DataTransfer();
                        transfer.items.add(new File([blob], 'photo.jpg', { type: 'image/jpeg' }));
                        event.target.files = transfer.files;
                        this.note = `Ready: ${canvas.width}×${canvas.height}, ${(blob.size / 1048576).toFixed(1)} MB`;
                    } catch (e) {
                        // Older browsers: upload the file as it is.
                        this.note = `Ready: ${(file.size / 1048576).toFixed(1)} MB`;
                    }
                    this.ready = true;
                },
            };
        }
    </script>
@endsection
