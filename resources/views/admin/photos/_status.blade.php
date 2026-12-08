@php
    [$label, $classes] = match ($status) {
        'ready' => ['Ready to review', 'bg-brand-green/10 text-brand-green-dark'],
        'failed' => ['Enhancing failed', 'bg-brand-red/10 text-brand-red'],
        'approved' => ['Published', 'bg-sand text-ink'],
        'rejected' => ['Rejected', 'bg-sand text-ink-soft'],
        default => ['Not enhanced yet', 'bg-amber-50 text-amber-800'],
    };
@endphp
<span class="rounded-full px-2 py-0.5 font-semibold {{ $classes }}">{{ $label }}</span>
