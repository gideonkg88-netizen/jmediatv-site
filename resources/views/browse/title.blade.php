@extends('layouts.app', ['tab' => null])
@section('title', $title['name'])
@php
    use App\Support\Format;
    $isSeries = ($title['kind'] ?? '') === 'series';
    $videos = $title['videos'] ?? [];
    $seasonCount = count(array_unique(array_filter(array_column($videos, 'season'))));
    $extra = $isSeries
        ? ($seasonCount > 1 ? "$seasonCount seasons" : count($videos) . ' episode' . (count($videos) === 1 ? '' : 's'))
        : Format::duration($videos[0]['duration_s'] ?? null);
    $watchUrl = fn ($v) => route('watch', ['video' => $v['id'], 'title' => $title['slug']]);
@endphp

@section('content')
<a class="icon-btn glass back-float" href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}" aria-label="Back"><x-icon name="back"/></a>

<header class="details-head">
    @include('partials.art', ['path' => ($title['backdrop'] ?? null) ?: ($title['poster'] ?? null), 'eager' => true])
    <div class="shade"></div>
    <div class="info">
        <span class="badge filled">{{ $isSeries ? 'Series' : 'Film' }}</span>
        <h1>{{ $title['name'] }}</h1>
        <div class="meta">
            @if (!empty($title['year']))<span>{{ $title['year'] }}</span>@endif
            @if (!empty($title['rating']))<span class="badge">{{ $title['rating'] }}+</span>@endif
            @if ($extra)<span>{{ $extra }}</span>@endif
        </div>
    </div>
</header>

<div class="details-body">
    @if (!$planActive)
        <a class="btn btn-play" href="{{ route('subscribe') }}">Subscribe to watch</a>
    @elseif ($next)
        @php
            $resume = ($next['resume_position_s'] ?? 0) > 0 && empty($next['completed']);
            $what = $isSeries && isset($next['season']) ? " S{$next['season']}:E{$next['episode']}" : '';
        @endphp
        <a class="btn btn-play" href="{{ $watchUrl($next) }}"><x-icon name="play"/>{{ ($resume ? 'Resume' : 'Play') . $what }}</a>
        @if ($resume)
            <div class="resume-line">
                @if ($p = Format::progress($next['resume_position_s'], $next['duration_s'] ?? null))
                    <span class="progress inline"><i style="width: {{ round($p * 100, 1) }}%"></i></span>
                @endif
                @if ($left = Format::duration(($next['duration_s'] ?? 0) - ($next['resume_position_s'] ?? 0)))
                    <span class="small muted">{{ $left }} left</span>
                @endif
            </div>
        @endif
    @else
        <span class="coming">Coming soon</span>
    @endif

    @if (!empty($title['synopsis']))<p class="synopsis">{{ $title['synopsis'] }}</p>@endif
    @if (!empty($title['genres']))
        <span class="small muted">Genres: {{ implode(', ', array_map('ucfirst', $title['genres'])) }}</span>
    @endif
    @if ($released = Format::date($title['release_date'] ?? null))
        <span class="small muted">Released {{ $released }}</span>
    @endif
</div>

@if ($isSeries && $videos)
    <div class="section-h">
        <h2>Episodes</h2><span class="underline"></span>
        @if (count($seasons) > 1)
            <div class="seasons">
                @foreach ($seasons as $s => $eps)
                    <a class="season-pill {{ (string) $s === (string) $season ? 'on' : '' }}" href="{{ route('title', ['slug' => $title['slug'], 'season' => $s]) }}#episodes">{{ $s === 'extras' ? 'Extras' : "Season $s" }}</a>
                @endforeach
            </div>
        @endif
    </div>
    <div class="episodes" id="episodes">
        @foreach ($seasons[$season] ?? $videos as $v)
            @php($p = !empty($v['completed']) ? 1 : Format::progress($v['resume_position_s'] ?? null, $v['duration_s'] ?? null))
            <a class="episode {{ $planActive ? '' : 'disabled' }}" href="{{ $planActive ? $watchUrl($v) : '#' }}">
                <span class="still">
                    @include('partials.art', ['path' => ($title['thumbnail'] ?? null) ?: ($title['backdrop'] ?? null) ?: ($title['poster'] ?? null)])
                    <span class="disc {{ !empty($v['completed']) ? 'done' : '' }}"><x-icon :name="!empty($v['completed']) ? 'check' : 'play'"/></span>
                    @if ($p)<span class="progress"><i style="width: {{ round($p * 100, 1) }}%"></i></span>@endif
                </span>
                <span>
                    <b class="title-sm">{{ isset($v['episode']) ? $v['episode'] . '. ' : '' }}{{ $v['name'] }}</b>
                    @if ($d = Format::duration($v['duration_s'] ?? null))<span class="small muted" style="display:block">{{ $d }}</span>@endif
                </span>
            </a>
        @endforeach
    </div>
@endif

@if (!empty($title['cast']))
    <div class="section-h"><h2>Cast</h2><span class="underline"></span></div>
    <div class="cast">
        @foreach ($title['cast'] as $m)
            <div class="cast-card">
                <span class="cast-photo">
                    {{ Format::initials($m['name']) }}
                    @if ($photo = \App\Services\Jammo::imageUrl($m['photo'] ?? null))<img src="{{ $photo }}" alt="" loading="lazy" onerror="this.remove()">@endif
                </span>
                <b class="title-sm">{{ $m['name'] }}</b>
                @if (!empty($m['character']))<span class="small muted">{{ $m['character'] }}</span>@endif
                @if (!empty($m['role']))<span class="role">{{ $m['role'] }}</span>@endif
            </div>
        @endforeach
    </div>
@endif

@if ($credits)
    <div class="section-h"><h2>Production</h2><span class="underline"></span></div>
    <dl class="credits">
        @foreach ($credits as [$label, $value])
            <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
        @endforeach
    </dl>
@endif
<div style="height: 40px"></div>
@endsection
