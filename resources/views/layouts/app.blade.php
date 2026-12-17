<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F5F5F2">

    <title>@hasSection('title')@yield('title') | @endif{{ config('app.name') }}</title>

    @include('partials.head')
</head>
<body data-page="@yield('page')">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-full focus:bg-lime focus:px-4 focus:py-2 focus:font-semibold focus:text-asphalt">Skip to content</a>

    <x-nav />

    <main id="main" class="ff-shell" tabindex="-1">
        <div class="ff-container ff-page">
            @yield('content')
        </div>
    </main>

    <div id="ff-toasts" class="ff-toasts" role="status" aria-live="polite"></div>

    @if (session('status'))
        <span hidden data-flash="{{ session('status') }}"></span>
    @endif

    {{-- shared confirmation dialog, driven by resources/js/modules/confirm.js --}}
    <dialog id="ff-confirm" class="ff-dialog" aria-labelledby="ff-confirm-title" style="width: min(420px, calc(100vw - 24px))">
        <div class="ff-dialog__panel ff-dialog__panel--sm">
            <h2 id="ff-confirm-title" class="ff-h2" data-confirm-title>Are you sure?</h2>
            <p class="ff-muted mt-2" data-confirm-message></p>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" class="ff-btn ff-btn--ghost" data-dialog-close data-autofocus>Cancel</button>
                <button type="button" class="ff-btn ff-btn--danger-solid" data-confirm-accept>Delete</button>
            </div>
        </div>
    </dialog>

    @stack('dialogs')
</body>
</html>
