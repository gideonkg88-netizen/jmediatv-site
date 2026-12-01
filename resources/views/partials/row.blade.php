<section class="row" data-row>
    <h2>{{ $row['heading'] }}</h2>
    <button class="strip-arrow prev" type="button" aria-label="Scroll left" hidden><x-icon name="chevron-left"/></button>
    <div class="strip {{ $row['type'] === 'top' ? 'tight' : '' }}">
        @foreach ($row['items'] as $i => $item)
            @if ($row['type'] === 'continue')
                @include('partials.continue', ['item' => $item])
            @elseif ($row['type'] === 'top')
                <div class="ranked">
                    <span class="num {{ $i + 1 >= 10 ? 'wide' : '' }}" aria-hidden="true">{{ $i + 1 }}</span>
                    @include('partials.poster', ['title' => $item])
                </div>
            @else
                @include('partials.poster', ['title' => $item])
            @endif
        @endforeach
    </div>
    <button class="strip-arrow next" type="button" aria-label="Scroll right" hidden><x-icon name="chevron"/></button>
</section>
