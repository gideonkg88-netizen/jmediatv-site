<a href="{{ route('title', $title['slug']) }}" class="poster lift" title="{{ $title['name'] }}">
    @include('partials.art', ['path' => $title['poster'] ?? null])
    <span class="scrim"></span>
    @include('partials.caption', ['title' => $title])
</a>
