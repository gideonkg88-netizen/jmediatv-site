@extends('layouts.app', ['tab' => 'account'])
@section('title', 'Link a TV')

@section('content')
@include('partials.bar', ['heading' => 'Link a TV'])
<div class="content narrow">
    @if ($linked = session('linked'))
        <div class="centre">
            <span class="big-icon ok"><x-icon name="check"/></span>
            <h2 class="headline-sm">{{ $linked }} is signed in</h2>
            <p class="muted" style="margin: 0">You can start watching on your TV now.</p>
            <a class="btn btn-secondary" href="{{ route('account') }}" style="max-width: 280px">Done</a>
        </div>
    @else
        <form class="form" method="post" action="{{ route('link-tv') }}" style="margin: 0; padding: 0">
            @csrf
            <p class="muted" style="margin: 0">Open the app on your TV. It shows a code like BCDF-2345. Type it here to sign the TV in to your account.</p>
            <div class="field code">
                <label for="code">Code on your TV</label>
                <input id="code" name="code" value="{{ old('code', $code) }}" maxlength="9" autocomplete="off" autocapitalize="characters" spellcheck="false" required autofocus placeholder="XXXX-XXXX">
            </div>
            @error('code')<p class="error-text" role="alert">{{ $message }}</p>@enderror
            <button class="btn btn-primary" type="submit">Link a TV</button>
        </form>
    @endif
</div>
@endsection
