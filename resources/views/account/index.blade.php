@extends('layouts.app', ['tab' => 'account'])
@section('title', 'Account')
@php
    use App\Support\Format;
    $name = trim((string) ($account['display_name'] ?? '')) ?: null;
    $screens = $sub['max_streams'] ?? 1;
@endphp

@section('content')
<div class="account">
    <div class="col">
        <div class="profile-head">
            @include('partials.avatar', ['name' => $name ?? $account['email'], 'size' => 'lg'])
            <div class="who">
                <p class="headline-sm">{{ $name ?? $account['email'] }}</p>
                @if ($name)<p class="muted">{{ $account['email'] }}</p>@endif
                @if ($phone = Format::phone($account['phone'] ?? null))<p class="small muted">M-Pesa {{ $phone }}</p>@endif
            </div>
        </div>

        <div class="membership {{ $sub['active'] ? 'active' : '' }}">
            <span class="label-sm">{{ $sub['active'] ? 'MEMBERSHIP' : 'NO ACTIVE PLAN' }}</span>
            @if ($sub['active'])
                <h2 class="headline-md">{{ $sub['plan_name'] ?? 'Active plan' }}</h2>
                <span style="color: rgba(255,255,255,.9)">{{ implode('  ·  ', array_filter([
                    ($d = Format::date($sub['expires_at'] ?? null)) ? "Active until $d" : null,
                    isset($sub['days_left']) ? $sub['days_left'] . ' days left' : null,
                ])) }}</span>
                <span class="small" style="color: rgba(255,255,255,.75)">{{ $screens }} screen{{ $screens === 1 ? '' : 's' }} at a time</span>
                <a class="btn pill no-icon" href="{{ route('subscribe') }}">Extend my plan</a>
            @else
                <h2 class="headline-md">Start watching today</h2>
                <span class="muted">Pay with M-Pesa and get every film and series straight away.</span>
                <a class="btn pill primary no-icon" href="{{ route('subscribe') }}">Subscribe</a>
            @endif
        </div>
    </div>

    <div class="col">
        <div class="group">
            <a class="setting" href="{{ route('devices') }}"><x-icon name="devices"/><span class="txt"><b>My devices</b><span>Where you're signed in</span></span><x-icon name="chevron" class="chev"/></a>
            <a class="setting" href="{{ route('link-tv') }}"><x-icon name="tv"/><span class="txt"><b>Link a TV</b><span>Sign in a TV with its code</span></span><x-icon name="chevron" class="chev"/></a>
            <a class="setting" href="{{ route('payments') }}"><x-icon name="receipt"/><span class="txt"><b>Payment history</b></span><x-icon name="chevron" class="chev"/></a>
            <a class="setting" href="{{ route('profile') }}"><x-icon name="person"/><span class="txt"><b>Profile and password</b></span><x-icon name="chevron" class="chev"/></a>
        </div>
        <div class="group">
            <form method="post" action="{{ route('signout') }}">@csrf
                <button class="setting" type="submit"><x-icon name="logout"/><span class="txt"><b>Sign out</b></span></button>
            </form>
            <form method="post" action="{{ route('signout.everywhere') }}" data-confirm="Sign out everywhere? Every phone and TV signed in to this account will need to sign in again.">@csrf
                <button class="setting danger" type="submit"><x-icon name="logout"/><span class="txt"><b>Sign out on all devices</b></span></button>
            </form>
        </div>
        <div class="card app-promo">
            <x-icon name="android"/>
            <span class="txt"><b class="title-sm">Get the app</b><br><span class="small muted">Watch on Android phones, tablets and TVs.</span></span>
            <a class="btn btn-small" href="{{ config('jtv.play_store_url') }}" target="_blank" rel="noopener" style="margin-left:auto">Google Play</a>
        </div>
        <a class="setting danger" href="{{ route('delete-account') }}" style="border-radius: 16px; background: var(--plum-900)"><x-icon name="close"/><span class="txt"><b>Delete account</b></span><x-icon name="chevron" class="chev"/></a>
        <p class="legal-links"><a href="{{ route('terms') }}">Terms</a><a href="{{ route('privacy') }}">Privacy policy</a><span>JTV on the web</span></p>
    </div>
</div>
@endsection
