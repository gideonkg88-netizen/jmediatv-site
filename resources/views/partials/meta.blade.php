{{-- Hero meta: rating badge, then year and extras joined with dots. --}}
@php($parts = array_values(array_filter(array_merge([$title['year'] ?? null], $extras ?? []))))
<div class="meta">
    @if (!empty($title['rating']))<span class="badge">{{ $title['rating'] }}+</span>@endif
    @if ($parts)<span>{{ implode('  ·  ', $parts) }}</span>@endif
</div>
