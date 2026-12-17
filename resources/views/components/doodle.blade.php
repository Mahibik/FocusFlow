@props(['name', 'size' => 64])

{{-- Small hand-drawn 2D line-art accents (PRD 7.3). Decorative only: aria-hidden, never carry meaning. --}}
@php
    $shapes = [
        'star' => '<path d="M32 6C34 22 42 30 58 32C42 34 34 42 32 58C30 42 22 34 6 32C22 30 30 22 32 6Z"/>',
        'orbit' => '<ellipse cx="32" cy="32" rx="27" ry="11" transform="rotate(-25 32 32)"/><circle cx="32" cy="32" r="7"/><circle cx="54" cy="21" r="2.6" fill="currentColor" stroke="none"/>',
        'squiggle' => '<path d="M3 34c6-11 10-11 14 0s8 11 14 0 10-11 14 0 8 11 14 0"/>',
        'bubble' => '<path d="M10 12h44a4 4 0 0 1 4 4v22a4 4 0 0 1-4 4H32L20 54V42h-10a4 4 0 0 1-4-4V16a4 4 0 0 1 4-4Z"/><path d="M18 24h28"/><path d="M18 32h16"/>',
        'burst' => '<path d="M32 6v13"/><path d="M11 15l9 9"/><path d="M53 15l-9 9"/><path d="M5 38h13"/><path d="M46 38h13"/>',
        'arrow' => '<path d="M6 46c12 8 32 6 42-18"/><path d="M36 26l13 3 1-14"/>',
        'timer' => '<circle cx="32" cy="37" r="20"/><path d="M32 37V25"/><path d="M32 37l9 5"/><path d="M26 9h12"/><path d="M32 9v8"/><path d="M50 17l4-4"/>',
        'checklist' => '<rect x="10" y="8" width="44" height="48" rx="8"/><path d="M19 23l4 4 7-8"/><path d="M36 24h10"/><path d="M19 41l4 4 7-8"/><path d="M36 42h10"/>',
        'calendar' => '<rect x="8" y="14" width="48" height="42" rx="8"/><path d="M8 27h48"/><path d="M22 8v12"/><path d="M42 8v12"/><path d="M20 38h4"/><path d="M30 38h4"/><path d="M40 38h4"/><path d="M20 47h4"/><path d="M30 47h4"/>',
        'target' => '<circle cx="32" cy="32" r="24"/><circle cx="32" cy="32" r="14"/><circle cx="32" cy="32" r="3.5" fill="currentColor" stroke="none"/><path d="M33 31l18-18"/><path d="M44 12h8v8"/>',
        'headphones' => '<path d="M10 40v-8a22 22 0 0 1 44 0v8"/><rect x="8" y="38" width="11" height="17" rx="4.5"/><rect x="45" y="38" width="11" height="17" rx="4.5"/>',
        'bolt' => '<path d="M36 6L14 36h16l-4 22 24-32H34l2-20Z"/>',
        'tomato' => '<path d="M32 20c-14 0-22 8-22 20s9 16 22 16 22-4 22-16-8-20-22-20Z"/><path d="M32 20c-2-6-6-9-12-9 2 5 6 8 12 9Z"/><path d="M32 20c2-6 6-9 12-9-2 5-6 8-12 9Z"/><path d="M32 20V9"/>',
        'plus' => '<path d="M32 12v40"/><path d="M12 32h40"/>',
        'dots' => '<circle cx="12" cy="12" r="2.6" fill="currentColor" stroke="none"/><circle cx="32" cy="12" r="2.6" fill="currentColor" stroke="none"/><circle cx="52" cy="12" r="2.6" fill="currentColor" stroke="none"/><circle cx="12" cy="32" r="2.6" fill="currentColor" stroke="none"/><circle cx="32" cy="32" r="2.6" fill="currentColor" stroke="none"/><circle cx="52" cy="32" r="2.6" fill="currentColor" stroke="none"/><circle cx="12" cy="52" r="2.6" fill="currentColor" stroke="none"/><circle cx="32" cy="52" r="2.6" fill="currentColor" stroke="none"/><circle cx="52" cy="52" r="2.6" fill="currentColor" stroke="none"/>',
        'wave' => '<path d="M6 20c6-8 10-8 14 0s8 8 14 0 10-8 14 0"/><path d="M6 36c6-8 10-8 14 0s8 8 14 0 10-8 14 0"/><path d="M6 52c6-8 10-8 14 0s8 8 14 0 10-8 14 0"/>',
        'loop' => '<path d="M8 40c0-14 14-22 24-14s0 24-12 14 4-26 24-22 20 16 14 24"/>',
    ];
@endphp
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="{{ $size }}" height="{{ $size }}" aria-hidden="true" focusable="false" {{ $attributes->merge(['class' => 'ff-doodle']) }}>{!! $shapes[$name] ?? '' !!}</svg>
