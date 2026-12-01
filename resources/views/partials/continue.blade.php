@php
    use App\Support\Format;
    $pct = Format::progress($item['position_s'] ?? 0, $item['duration_s'] ?? null) ?? 0;
    $left = isset($item['duration_s']) ? Format::duration($item['duration_s'] - $item['position_s']) : null;
    $sub = ($item['video_name'] ?? '') !== $item['title']['name'] ? $item['video_name'] : ($left ? "$left left" : null);
@endphp
<div class="continue">
    <a class="still lift" href="{{ route('watch', ['video' => $item['video_id'], 'title' => $item['title']['slug']]) }}" title="Resume {{ $item['title']['name'] }}">
        @include('partials.art', ['path' => ($item['title']['thumbnail'] ?? null) ?: ($item['title']['backdrop'] ?? null) ?: ($item['title']['poster'] ?? null)])
        <span class="scrim"></span>
        <span class="disc"><x-icon name="play"/></span>
        @include('partials.caption', ['title' => $item['title']])
        <span class="progress"><i style="width: {{ round($pct * 100, 1) }}%"></i></span>
    </a>
    @if ($sub)<span class="sub">{{ $sub }}</span>@endif
</div>
