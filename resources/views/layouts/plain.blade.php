<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0E0719">
    <title>@hasSection('title')@yield('title') · @endif JTV</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/jtv.css') }}?v={{ filemtime(public_path('css/jtv.css')) }}">
    @stack('head')
</head>
<body>
<main class="glow">
    @yield('content')
</main>
<script src="{{ asset('js/jtv.js') }}?v={{ filemtime(public_path('js/jtv.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
