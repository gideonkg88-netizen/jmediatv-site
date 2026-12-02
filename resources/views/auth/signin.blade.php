@extends('layouts.plain')
@section('title', 'Sign in')

@section('content')
<form class="form" method="post" action="{{ route('signin') }}">
    @csrf
    <div class="brand">
        <img class="logo-img xl" src="{{ asset('images/jtv-wordmark.png') }}" alt="JTV">
        <h1 class="headline-sm">Unlimited films and series.</h1>
        <p class="muted" style="margin: 0">Watch on the web, your phone, tablet and TV.</p>
    </div>
    @if ($expired)<p class="notice">You were signed out. Please sign in again.</p>@endif
    <div class="field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
    </div>
    @include('partials.password', ['name' => 'password', 'required' => true])
    @error('form')<p class="error-text" role="alert">{{ $message }}</p>@enderror
    @error('email')<p class="error-text" role="alert">{{ $message }}</p>@enderror
    <button class="btn btn-primary" type="submit">Sign in</button>

    @if (config('jtv.google_client_id'))
        <div class="or">or</div>
        <div class="google-slot" id="google-button"></div>
    @endif
    <a class="text-btn" href="{{ route('register') }}" style="text-align: center">New here? Create an account</a>
    <p class="legal-links"><a href="{{ route('terms') }}">Terms</a><a href="{{ route('privacy') }}">Privacy policy</a><a href="{{ route('delete-account') }}">Delete account</a></p>
</form>

@if (config('jtv.google_client_id'))
    <form method="post" action="{{ route('google') }}" id="google-form" hidden>
        @csrf
        <input type="hidden" name="credential">
    </form>
    @push('scripts')
        <script src="https://accounts.google.com/gsi/client" async defer onload="jtvGoogle()"></script>
        <script>
            function jtvGoogle() {
                google.accounts.id.initialize({
                    client_id: @json(config('jtv.google_client_id')),
                    callback: (r) => {
                        const f = document.getElementById('google-form');
                        f.credential.value = r.credential;
                        f.submit();
                    },
                });
                const slot = document.getElementById('google-button');
                google.accounts.id.renderButton(slot, {
                    theme: 'filled_black', size: 'large', shape: 'pill', text: 'continue_with',
                    width: Math.min(slot.clientWidth || 400, 400),
                });
            }
        </script>
    @endpush
@endif
@endsection
