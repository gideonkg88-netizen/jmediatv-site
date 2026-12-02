@extends('layouts.app', ['tab' => 'home'])

@section('content')
<header class="topbar" data-topbar>
    <img class="logo-img topbar-logo" src="{{ asset('images/jtv-wordmark.png') }}" alt="JTV">
    @if ($account['plan_active'] ?? false)<span class="premium">PREMIUM</span>@endif
    <a href="{{ route('account') }}" aria-label="Account">@include('partials.avatar', ['name' => ($account['display_name'] ?? null) ?: ($account['email'] ?? null)])</a>
</header>

@if ($featured)
    <section class="hero" data-hero aria-roledescription="carousel" aria-label="Featured">
        @foreach ($featured as $i => $t)
            <a class="hero-slide {{ $i === 0 ? 'on' : '' }}" href="{{ route('title', $t['slug']) }}" tabindex="-1" aria-hidden="{{ $i === 0 ? 'false' : 'true' }}">
                <div class="art">
                    @if ($tall = \App\Services\Jammo::imageUrl(($t['mobile_backdrop'] ?? null) ?: ($t['poster'] ?? null) ?: ($t['backdrop'] ?? null)))
                        <img class="tall" src="{{ $tall }}" alt="" loading="{{ $i === 0 ? 'eager' : 'lazy' }}">
                    @endif
                    @if ($wide = \App\Services\Jammo::imageUrl(($t['backdrop'] ?? null) ?: ($t['poster'] ?? null)))
                        <img class="wide" src="{{ $wide }}" alt="" loading="{{ $i === 0 ? 'eager' : 'lazy' }}">
                    @endif
                </div>
            </a>
        @endforeach
        <div class="hero-shade"></div>
        <div class="hero-info">
            @foreach ($featured as $i => $t)
                <div class="hero-pane {{ $i === 0 ? 'on' : '' }}" data-pane>
                    <span class="eyebrow">{{ ($t['kind'] ?? '') === 'series' ? 'SERIES' : 'FILM' }}</span>
                    <h1>{{ $t['name'] }}</h1>
                    @include('partials.meta', ['title' => $t, 'extras' => array_map('ucfirst', array_slice($t['genres'] ?? [], 0, 2))])
                    @if (!empty($t['synopsis']))<p class="synopsis">{{ $t['synopsis'] }}</p>@endif
                    <div class="hero-actions">
                        <a class="btn pill primary" href="{{ route('title.play', $t['slug']) }}" data-busy-on-click><x-icon name="play"/>Play</a>
                        <a class="btn pill" href="{{ route('title', $t['slug']) }}"><x-icon name="info"/>More info</a>
                    </div>
                </div>
            @endforeach
            @if (count($featured) > 1)
                <div class="dots" role="tablist">
                    @foreach ($featured as $i => $t)
                        <button type="button" class="{{ $i === 0 ? 'on' : '' }}" data-dot="{{ $i }}" aria-label="Show {{ $t['name'] }}"></button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@else
    <div style="height: 64px"></div>
@endif

<div class="rows">
    @foreach ($rows as $row)
        @include('partials.row', ['row' => $row])
    @endforeach
    @if (!$rows && !$featured)
        <p class="empty">Nothing to watch here yet. Check back soon.</p>
    @endif
</div>
@endsection
