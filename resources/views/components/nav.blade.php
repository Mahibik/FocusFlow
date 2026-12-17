{{--
    Floating top navigation (PRD 7.6): icon-only, tooltip with the menu name,
    active icon in Neon Lime. One element, restyled by CSS for desktop, tablet
    and phone (items float at the bottom on phones). Position and size never
    change when the active item changes.
--}}
@php
    $items = [
        ['dashboard', 'Dashboard', 'layout-dashboard', ['dashboard']],
        ['tasks.index', 'Tasks', 'list-checks', ['tasks.*', 'categories.*']],
        ['pomodoro.index', 'Pomodoro', 'timer', ['pomodoro.*', 'playlists.*']],
        ['calendar.index', 'Calendar', 'calendar-days', ['calendar.*', 'schedules.*']],
        ['goals.index', 'Goals', 'target', ['goals.*']],
        ['analytics.index', 'Analytics', 'chart-no-axes-combined', ['analytics.*']],
        ['settings.edit', 'Settings', 'settings', ['settings.*']],
    ];
@endphp

<header class="ff-nav ff-on-dark">
    <a href="{{ route('dashboard') }}" class="ff-nav__brand" aria-label="FocusFlow, go to dashboard">
        <img class="ff-logo-full" src="{{ asset('brand/logo-primary-dark.svg') }}" alt="FocusFlow" width="136" height="32">
        <img class="ff-logo-mark" src="{{ asset('brand/logo-icon.svg') }}" alt="" width="32" height="32">
    </a>

    <nav class="ff-nav__items" aria-label="Main">
        @foreach ($items as [$route, $label, $icon, $patterns])
            <a href="{{ route($route) }}"
               class="ff-nav__item ff-tip"
               data-tip="{{ $label }}"
               aria-label="{{ $label }}"
               @if (request()->routeIs(...$patterns)) aria-current="page" @endif>
                <x-icon :name="$icon" />
            </a>
        @endforeach
    </nav>

    <a href="{{ route('profile.edit') }}"
       class="ff-nav__item ff-nav__profile ff-tip"
       data-tip="Profile"
       aria-label="Profile"
       @if (request()->routeIs('profile.*')) aria-current="page" @endif>
        <x-icon name="user-round" />
    </a>
</header>
