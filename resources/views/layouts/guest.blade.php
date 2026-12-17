<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#171717">

    <title>@hasSection('title')@yield('title') | @endif{{ config('app.name') }}</title>

    @include('partials.head')
</head>
@php
    // shape, size, position, colour, float seconds, delay, tilt, visibility
    $decor = [
        // left side
        ['orbit',      132, 'left: 5%; top: 8%',        'text-lime',   9,  0,   -8, 'hidden lg:block'],
        ['timer',       84, 'left: 18%; top: 25%',      'text-paper',  10, 0.8, -6, 'hidden 2xl:block'],
        ['star',        30, 'left: 5%; top: 34%',       'text-lime',   6,  0.5, 0,  'hidden md:block'],
        ['checklist',   78, 'left: 9%; top: 43%',       'text-lime',   11, 1.4, 5,  'hidden lg:block'],
        ['headphones',  80, 'left: 3%; top: 60%',       'text-paper',  9,  0.2, -4, 'hidden md:block'],
        ['tomato',      74, 'left: 19%; bottom: 20%',   'text-lime',   8,  1.0, 7,  'hidden 2xl:block'],
        ['squiggle',   112, 'left: 3%; bottom: 8%',     'text-forest', 10, 0.6, -6, 'hidden sm:block'],
        ['plus',        26, 'left: 15%; bottom: 7%',    'text-paper',  7,  1.6, 0,  'hidden md:block'],
        ['dots',        54, 'left: 22%; top: 7%',       'text-forest', 12, 0.3, 0,  'hidden 2xl:block'],
        ['bubble',      70, 'left: 24%; top: 47%',      'text-paper',  12, 0.4, -10, 'hidden 2xl:block'],
        ['star',        42, 'left: 22%; top: 72%',      'text-paper',  7,  1.2, 0,  'hidden lg:block'],
        ['wave',        64, 'left: 11%; top: 81%',      'text-lime',   13, 0.9, 0,  'hidden lg:block'],
        // right side
        ['burst',       66, 'right: 8%; top: 12%',      'text-lime',   8,  0.3, 8,  ''],
        ['calendar',    86, 'right: 16%; top: 23%',     'text-paper',  10, 1.1, 6,  'hidden 2xl:block'],
        ['star',        30, 'right: 26%; top: 14%',     'text-lime',   6,  0.9, 0,  'hidden 2xl:block'],
        ['target',      92, 'right: 5%; top: 34%',      'text-lime',   11, 0.2, -5, 'hidden md:block'],
        ['loop',       104, 'right: 4%; top: 56%',      'text-paper',  11, 0,   0,  'hidden lg:block'],
        ['bolt',        56, 'right: 19%; top: 62%',     'text-lime',   7,  1.7, 6,  'hidden lg:block'],
        ['arrow',       84, 'right: 17%; bottom: 9%',   'text-lime',   9,  1.8, 0,  'hidden md:block'],
        ['orbit',       72, 'right: 27%; bottom: 24%',  'text-forest', 10, 2.2, 14, 'hidden 2xl:block'],
        ['plus',        22, 'right: 11%; bottom: 30%',  'text-lime',   7,  0.6, 0,  'hidden md:block'],
        ['dots',        54, 'right: 26%; top: 8%',      'text-paper',  12, 0.8, 0,  'hidden 2xl:block'],
        ['wave',        60, 'right: 8%; top: 76%',      'text-forest', 12, 0.4, 0,  'hidden lg:block'],
        ['headphones',  58, 'right: 3%; bottom: 6%',    'text-paper',  10, 1.3, 8,  'hidden xl:block'],
        // near the top and bottom edge, either side of the logo
        ['star',        22, 'left: 38%; top: 4%',       'text-lime',   6,  0.2, 0,  'hidden md:block'],
        ['star',        18, 'right: 36%; top: 6%',      'text-paper',  7,  1.0, 0,  'hidden md:block'],
        ['star',        20, 'left: 41%; bottom: 3%',    'text-forest', 8,  0.7, 0,  'hidden 2xl:block'],
        ['plus',        20, 'right: 40%; bottom: 4%',   'text-lime',   9,  1.5, 0,  'hidden 2xl:block'],
    ];
@endphp
<body data-page="auth">
    <div class="ff-auth">
        {{-- decorative stage: rings, dot grid, glow and floating line-art in the brand palette --}}
        <div class="ff-auth__bg" aria-hidden="true">
            <span class="ff-auth__ring" style="--s: 560px"></span>
            <span class="ff-auth__ring" style="--s: 820px"></span>
            <span class="ff-auth__ring" style="--s: 1120px"></span>

            <svg class="ff-auth__timer" viewBox="0 0 120 120" width="380" height="380" focusable="false">
                <circle cx="60" cy="60" r="55" pathLength="100" class="ff-auth__timer-track"/>
                <circle cx="60" cy="60" r="55" pathLength="100" class="ff-auth__timer-value"/>
            </svg>

            @foreach ($decor as [$shape, $size, $pos, $color, $seconds, $delay, $tilt, $visibility])
                <x-doodle :name="$shape" :size="$size" :class="'ff-auth__deco '.$color.' '.$visibility" :style="$pos.'; --d: '.$seconds.'s; --delay: '.$delay.'s; --r: '.$tilt.'deg'" />
            @endforeach
        </div>

        <main class="ff-auth__main ff-page" id="main">
            <div class="ff-auth__stack">
                <a href="{{ url('/') }}" class="ff-auth__logo" aria-label="FocusFlow">
                    <img src="{{ asset('brand/logo-primary-dark.svg') }}" alt="FocusFlow" width="169" height="40" style="height: 40px; width: auto">
                </a>

                <div class="ff-auth__card">
                    @yield('content')
                </div>

                <p class="ff-auth__tagline">Plan the day. Protect the focus. See it add up.</p>
            </div>
        </main>
    </div>
</body>
</html>
