{{-- Artwork with the branded fallback for titles without an image. --}}
<div class="art">
    @if (!empty($fallback))<span class="fallback">{{ $fallback }}</span>@endif
    @if ($url = \App\Services\Jammo::imageUrl($path ?? null))
        <img src="{{ $url }}" alt="" loading="{{ $eager ?? false ? 'eager' : 'lazy' }}" onerror="this.remove()">
    @endif
</div>
