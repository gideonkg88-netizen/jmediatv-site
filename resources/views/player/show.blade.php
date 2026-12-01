@extends('layouts.app', ['full' => true])
@section('title', $title['name'] ?? 'Watch')
@php
    $isSeries = ($title['kind'] ?? '') === 'series';
    $sub = $isSeries && $video ? (isset($video['season']) ? "S{$video['season']}:E{$video['episode']}  " : '') . $video['name'] : null;
    $exit = $title ? route('title', $title['slug']) : route('home');
@endphp

@section('content')
<div class="player" data-player
     data-video="{{ $videoId }}"
     data-start="{{ route('watch.start') }}"
     data-heartbeat="{{ route('watch.heartbeat') }}"
     data-stop="{{ route('watch.stop') }}"
     data-exit="{{ $exit }}"
     data-subscribe="{{ route('subscribe') }}"
     @if ($nextVideo) data-next="{{ route('watch', ['video' => $nextVideo['id'], 'title' => $title['slug']]) }}" @endif>
    <video playsinline controls preload="auto"></video>

    <div class="player-top">
        <a class="icon-btn" href="{{ $exit }}" aria-label="Back" data-exit-link><x-icon name="back"/></a>
        <div class="t">
            <b>{{ $title['name'] ?? '' }}</b>
            @if ($sub)<span>{{ $sub }}</span>@endif
        </div>
        <span class="quality-badge" data-quality-badge hidden></span>
        <button class="icon-btn" type="button" aria-label="Settings" data-settings><x-icon name="settings"/></button>
    </div>

    <div class="menu" data-menu hidden></div>

    <div class="starting" data-starting>
        <div class="spinner"></div>
        <b class="title-md">{{ $title['name'] ?? '' }}</b>
    </div>

    @if ($nextVideo)
        <a class="btn btn-play next-up" href="{{ route('watch', ['video' => $nextVideo['id'], 'title' => $title['slug']]) }}" data-next-up hidden>
            <x-icon name="skip"/>Next episode
        </a>
    @endif

    <div class="overlay" data-overlay hidden>
        <div class="box">
            <h2 class="headline-sm" data-o-heading></h2>
            <p class="muted" data-o-body style="margin: 0"></p>
            <button class="btn btn-primary" type="button" data-o-primary></button>
            <button class="btn btn-secondary" type="button" data-o-secondary></button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/hls.js/1.5.13/hls.min.js" defer></script>
    <script src="{{ asset('js/player.js') }}?v={{ filemtime(public_path('js/player.js')) }}" defer></script>
@endpush
