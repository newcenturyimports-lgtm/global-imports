@props(['name' => null, 'size' => 22])

{{-- Categories carry an icon name in the database; this maps it to a glyph.
     Anything unrecognised falls back to a basket rather than nothing. --}}
@php
    $paths = [
        'wheat'   => '<path d="M12 21V9"/><path d="M12 9c0-2.2-1.3-4-3-4 0 2.2 1.3 4 3 4Z"/><path d="M12 9c0-2.2 1.3-4 3-4 0 2.2-1.3 4-3 4Z"/><path d="M12 15c0-2.2-1.3-4-3-4 0 2.2 1.3 4 3 4Z"/><path d="M12 15c0-2.2 1.3-4 3-4 0 2.2-1.3 4-3 4Z"/>',
        'cup'     => '<path d="M4 8h12v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V8Z"/><path d="M16 9h2.5a2.5 2.5 0 0 1 0 5H16"/><path d="M7 3v2M11 3v2"/>',
        'pepper'  => '<path d="M11 20c-4 0-7-3-7-7 0-3 2-5 5-5 2 0 3 1 4 2"/><path d="M13 10c1-1 2-2 4-2 3 0 4 2 4 4 0 4-3 8-7 8"/><path d="M12 8V5a2 2 0 0 1 2-2h1"/>',
        'can'     => '<rect x="6" y="3" width="12" height="18" rx="2"/><path d="M6 8h12M6 16h12"/>',
        'leaf'    => '<path d="M4 20c0-8 5-14 16-15 1 11-5 16-13 16H4Z"/><path d="M4 20c4-5 8-7 12-8"/>',
        'sunrise' => '<path d="M12 3v5M5.6 9.6 4 8M18.4 9.6 20 8M2 18h20M6 18a6 6 0 0 1 12 0"/>',
        'bottle'  => '<path d="M10 3h4v3l1.8 2.4A4 4 0 0 1 16.6 11v8a2 2 0 0 1-2 2h-5a2 2 0 0 1-2-2v-8a4 4 0 0 1 .8-2.6L10 6V3Z"/><path d="M7.6 14h9"/>',
    ];
    $glyph = $paths[$name] ?? '<path d="M3 7h18l-1.6 11.2A2 2 0 0 1 17.4 20H6.6a2 2 0 0 1-2-1.8L3 7Z"/><path d="M8 7 10 3M16 7 14 3"/>';
@endphp

<svg {{ $attributes }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24"
     fill="none" stroke="currentColor" stroke-width="1.8"
     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $glyph !!}</svg>
