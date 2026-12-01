@extends('layouts.app', ['tab' => 'account'])
@section('title', 'My devices')
@php use App\Support\Format; @endphp

@section('content')
@include('partials.bar', ['heading' => 'My devices'])
<div class="content narrow" data-refresh="30">
    <p class="muted" style="margin: 0 0 16px">Phones, TVs and browsers signed in to your account. One can watch at a time.</p>
    @if (session('status'))<p class="ok-text" style="margin-bottom: 12px">{{ session('status') }}</p>@endif
    @forelse ($devices as $d)
        @php
            $name = $d['name'] ?? 'Unknown device';
            $icon = str_starts_with($name, 'Web') ? 'web' : (preg_match('/tv|android tv|shield|bravia/i', $name) ? 'tv' : 'phone');
            $np = $d['now_playing'] ?? null;
        @endphp
        <div class="card device">
            <x-icon :name="$icon"/>
            <div class="txt">
                <b class="title-md">{{ $name }}</b>
                @if (!empty($d['this_device']))<span class="tag this">THIS DEVICE</span>@endif
                @if ($np)<span class="tag live">LIVE</span>@endif
                <div class="small muted">
                    @if (!($d['signed_in'] ?? true))
                        Not signed in
                    @else
                        {{ implode('  ·  ', array_filter([
                            ($a = Format::relative($d['last_active_at'] ?? null)) ? "Last active $a" : null,
                            ($s = Format::date($d['signed_in_at'] ?? null)) ? "Signed in $s" : null,
                        ])) }}
                    @endif
                </div>
                @if ($np)
                    <div class="now-playing">
                        <span class="eq"><i></i><i></i><i></i></span>
                        Now watching: {{ ($np['title_name'] ?? null) ?: ($np['video_name'] ?? 'a video') }}@if (!empty($np['title_name']) && !empty($np['video_name']) && $np['video_name'] !== $np['title_name']) · {{ $np['video_name'] }}@endif
                    </div>
                @endif
                @if (!empty($d['id']))
                    <form method="post" action="{{ route('devices.signout', $d['id']) }}"
                          data-confirm="{{ !empty($d['this_device']) ? "Sign out of this device? You'll need to sign in again to watch here." : "Sign out $name? Anything playing there will stop, and it will need to sign in again." }}">
                        @csrf
                        <button class="btn btn-small danger" type="submit">{{ $np ? 'Stop and sign out' : 'Sign out' }}</button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <p class="empty" style="padding-top: 40px">No devices are signed in.</p>
    @endforelse
    <p class="small muted" style="margin-top: 16px">This page updates by itself.</p>
</div>
@endsection
