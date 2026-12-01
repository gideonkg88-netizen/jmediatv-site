@extends('layouts.app', ['tab' => 'search'])
@section('title', 'Search')

@section('content')
<div class="content">
    <form class="search-wrap" method="get" action="{{ route('search') }}" data-search>
        <div class="search-box">
            <x-icon name="search"/>
            <input type="search" name="q" value="{{ $q }}" placeholder="Search films, series, genres" autocomplete="off" aria-label="Search" autofocus>
            @if ($q !== '')<a class="icon-btn clear" href="{{ route('search', array_filter(['kind' => $kind])) }}" aria-label="Clear"><x-icon name="close"/></a>@endif
        </div>
        @if ($kind)<input type="hidden" name="kind" value="{{ $kind }}">@endif
        <div class="chips">
            @foreach ([null => 'All', 'film' => 'Films', 'series' => 'Series'] as $value => $label)
                <a class="chip {{ $kind === ($value ?: null) ? 'on' : '' }}" href="{{ route('search', array_filter(['q' => $q, 'kind' => $value ?: null])) }}">{{ $label }}</a>
            @endforeach
        </div>
    </form>

    <h2 class="title-lg" style="margin-top: 16px">{{ $q === '' ? 'Browse everything' : 'Results' }}</h2>
    @if ($titles)
        <div class="grid">
            @foreach ($titles as $t)
                @include('partials.poster', ['title' => $t])
            @endforeach
        </div>
    @else
        <p class="empty" style="padding-top: 60px">
            @if ($q !== '') No matches for "{{ $q }}". Try another title or genre. @else Nothing to watch here yet. @endif
        </p>
    @endif
</div>
@endsection
