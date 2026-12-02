<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0E0719">
    <title>@yield('title') · JTV</title>
    <meta name="description" content="@yield('description')">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/jtv.css') }}?v={{ filemtime(public_path('css/jtv.css')) }}">
</head>
<body>
<header class="doc-head">
    <a href="{{ route('home') }}" aria-label="JTV home"><img class="logo-img" src="{{ asset('images/jtv-wordmark.png') }}" alt="JTV"></a>
    @if (app(\App\Services\Jammo::class)->signedIn())
        <a class="btn btn-small" href="{{ route('account') }}">Account</a>
    @else
        <a class="btn btn-small" href="{{ route('signin') }}">Sign in</a>
    @endif
</header>
<main class="doc">
    @yield('content')
</main>
<footer class="doc-foot">
    <span>© {{ date('Y') }} {{ config('jtv.company') }}</span>
    <a href="{{ route('terms') }}">Terms of service</a>
    <a href="{{ route('privacy') }}">Privacy policy</a>
    <a href="{{ route('delete-account') }}">Delete your account</a>
    <a href="mailto:{{ config('jtv.support_email') }}">{{ config('jtv.support_email') }}</a>
</footer>
<script src="{{ asset('js/jtv.js') }}?v={{ filemtime(public_path('js/jtv.js')) }}" defer></script>
</body>
</html>
