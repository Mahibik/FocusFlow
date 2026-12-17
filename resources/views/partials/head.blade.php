{{-- Favicons: one source (public/brand), referenced from every layout. --}}
<link rel="icon" href="{{ asset('brand/favicon.ico') }}" sizes="48x48">
<link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png') }}">

{{--
    Runs before first paint:
    - "js" enables the progress-bar entrance animation.
    - "no-vt" is added when the browser cannot do cross-document View Transitions,
      so the CSS fade + slide-up fallback runs instead (PRD 7.7). The two never run together.
--}}
<script>
    (function (root) {
        root.classList.add('js');
        if (!('CSSViewTransitionRule' in window)) root.classList.add('no-vt');
    })(document.documentElement);
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
