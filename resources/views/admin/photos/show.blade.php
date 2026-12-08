@extends('admin.layout')

@section('title', 'Photo — '.$photo->product->name)

@php
    $current = $photo->product->image && file_exists(public_path('images/products/'.$photo->product->image))
        ? asset('images/products/'.$photo->product->image) : null;
@endphp

@section('content')
    <a href="{{ route('admin.photos.index') }}" class="text-sm text-brand-green hover:underline">← Photo studio</a>

    <div class="mt-3 mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-display text-2xl text-ink">{{ $photo->product->name }}{{ $photo->product->weight ? ' · '.$photo->product->weight : '' }}</h1>
        <span class="text-xs">@include('admin.photos._status', ['status' => $photo->status])</span>
    </div>

    @if($photo->status === 'failed' && $photo->error)
        <div class="mb-6 rounded-xl bg-brand-red/10 ring-1 ring-brand-red/30 text-brand-red px-4 py-3 text-sm">Last attempt failed: {{ $photo->error }}</div>
    @endif

    <div class="grid sm:grid-cols-2 {{ $current ? 'lg:grid-cols-3' : '' }} gap-4 mb-6">
        <figure class="bg-white ring-1 ring-sand rounded-xl overflow-hidden">
            <a href="{{ route('admin.photos.file', [$photo, 'original']) }}" target="_blank">
                <img src="{{ route('admin.photos.file', [$photo, 'original']) }}" class="w-full aspect-[3/4] object-contain bg-cream" alt="Shop photo">
            </a>
            <figcaption class="px-3 py-2 text-xs text-ink-soft">Shop photo (original)</figcaption>
        </figure>

        <figure class="bg-white ring-1 ring-sand rounded-xl overflow-hidden {{ $photo->enhanced_path ? 'ring-2 ring-brand-green' : '' }}">
            @if($photo->enhanced_path)
                <a href="{{ route('admin.photos.file', [$photo, 'enhanced']) }}?v={{ $photo->attempts }}" target="_blank">
                    <img src="{{ route('admin.photos.file', [$photo, 'enhanced']) }}?v={{ $photo->attempts }}" class="w-full aspect-[3/4] object-contain bg-cream" alt="Enhanced">
                </a>
            @else
                <div class="w-full aspect-[3/4] bg-cream flex items-center justify-center text-sm text-ink-soft px-6 text-center">Not enhanced yet</div>
            @endif
            <figcaption class="px-3 py-2 text-xs text-ink-soft">AI enhanced{{ $photo->enhanced_path ? ' · attempt '.$photo->attempts : '' }}</figcaption>
        </figure>

        @if($current)
            <figure class="bg-white ring-1 ring-sand rounded-xl overflow-hidden">
                <img src="{{ $current }}" class="w-full aspect-[3/4] object-contain bg-cream" alt="Current photo on the website">
                <figcaption class="px-3 py-2 text-xs text-ink-soft">On the website now</figcaption>
            </figure>
        @endif
    </div>

    @if($photo->isOpen())
        <div class="grid lg:grid-cols-2 gap-6">
            {{-- Decide --}}
            <div class="bg-white ring-1 ring-sand rounded-xl p-4 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-soft">Approve</h2>
                <p class="text-sm text-ink-soft">Check the label carefully: the name, weight and every word must match the real pack.</p>

                @if($photo->enhanced_path)
                    <form method="POST" action="{{ route('admin.photos.approve', $photo) }}">
                        @csrf
                        <button class="btn-primary w-full">Approve the AI photo and publish it</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('admin.photos.approve', $photo) }}" onsubmit="return confirm('Publish the shop photo exactly as it was taken?')">
                    @csrf
                    <input type="hidden" name="use" value="original">
                    <button class="btn-ghost w-full !py-2 text-xs">Publish the original shop photo instead</button>
                </form>
                <form method="POST" action="{{ route('admin.photos.reject', $photo) }}" onsubmit="return confirm('Reject this photo? The website keeps its current picture.')">
                    @csrf
                    <button class="w-full text-xs text-brand-red hover:underline py-1">Reject</button>
                </form>
            </div>

            {{-- Try again --}}
            @if($configured)
                <form method="POST" action="{{ route('admin.photos.enhance', $photo) }}" x-data="{ busy: false }" @submit="busy = true"
                      class="bg-white ring-1 ring-sand rounded-xl p-4 space-y-3">
                    @csrf
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-soft">{{ $photo->enhanced_path ? 'Not right? Try again' : 'Enhance with AI' }}</h2>

                    <div>
                        <label class="block text-xs text-ink-soft mb-1">Background</label>
                        <div class="flex flex-wrap gap-4 text-sm">
                            @foreach(\App\Models\PhotoEnhancement::BACKGROUNDS as $value => $label)
                                <label class="inline-flex items-center gap-2"><input type="radio" name="background" value="{{ $value }}" @checked($photo->background === $value)> {{ $label }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs text-ink-soft mb-1">Tell the AI what to fix</label>
                        <textarea name="notes" rows="2" maxlength="1000" placeholder="e.g. keep the green band at the bottom; the text says 50 cubes" class="w-full rounded-lg border-sand text-sm">{{ $photo->notes }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs text-ink-soft mb-1">Model</label>
                        <select name="model" class="w-full rounded-lg border-sand text-sm">
                            @foreach($models as $model)
                                <option value="{{ $model }}" @selected(($photo->model ?: $models[0]) === $model)>{{ $model }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn-ghost w-full" :disabled="busy">
                        <span x-show="! busy">{{ $photo->enhanced_path ? 'Enhance again' : 'Enhance' }}</span>
                        <span x-show="busy" x-cloak>Enhancing… this can take up to 2 minutes</span>
                    </button>
                </form>
            @endif
        </div>
    @endif

    <dl class="mt-6 text-xs text-ink-soft grid sm:grid-cols-2 gap-x-6 gap-y-1">
        <div>Uploaded {{ $photo->created_at->format('M j, Y g:ia') }}{{ $photo->uploader ? ' by '.$photo->uploader->name : '' }}</div>
        <div>AI attempts: {{ $photo->attempts }}{{ $photo->cost !== null ? ' · cost about $'.number_format((float) $photo->cost, 2) : '' }}</div>
        @if($photo->reviewed_at)
            <div>{{ ucfirst($photo->status) }} {{ $photo->reviewed_at->format('M j, Y g:ia') }}{{ $photo->reviewer ? ' by '.$photo->reviewer->name : '' }}</div>
        @endif
        <div><a href="{{ route('admin.products.edit', $photo->product) }}" class="text-brand-green hover:underline">Edit the product</a></div>
    </dl>
@endsection
