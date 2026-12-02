<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0E0719">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif JTV</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/jtv.css') }}?v={{ filemtime(public_path('css/jtv.css')) }}">
    @stack('head')
</head>
<body>
@php($tab = $tab ?? null)
@if (!($full ?? false))
    <nav class="nav" aria-label="Main">
        <a href="{{ route('home') }}" class="jmark" aria-label="JTV home"><img src="{{ asset('images/jtv-icon-256.png') }}" alt="JTV"></a>
        @foreach ([['home', 'Home', 'home'], ['search', 'Search', 'search'], ['account', 'Account', 'account']] as [$route, $label, $icon])
            <a href="{{ route($route) }}" class="nav-item {{ $tab === $route ? 'on' : '' }}" @if ($tab === $route) aria-current="page" @endif>
                <span class="ind"><x-icon :name="$icon"/></span>{{ $label }}
            </a>
        @endforeach
    </nav>
@endif
<main class="page {{ ($full ?? false) ? 'full' : '' }}">
    @yield('content')
</main>
<script src="{{ asset('js/jtv.js') }}?v={{ filemtime(public_path('js/jtv.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
