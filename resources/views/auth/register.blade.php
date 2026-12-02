@extends('layouts.plain')
@section('title', 'Create your account')

@section('content')
<form class="form" method="post" action="{{ route('register') }}">
    @csrf
    <div class="brand" style="padding-bottom: 8px">
        <a href="{{ route('signin') }}" aria-label="JTV"><img class="logo-img lg" src="{{ asset('images/jtv-wordmark.png') }}" alt="JTV"></a>
    </div>
    <h1 class="headline-sm" style="padding: 8px 0 4px">Create your account</h1>
    <div class="field">
        <label for="name">Your name</label>
        <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required autofocus maxlength="80">
    </div>
    <div class="field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
    </div>
    <div class="field">
        <label for="phone">M-Pesa number (optional)</label>
        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="0712 345 678" autocomplete="tel">
        <span class="help">Used to pay for your plan. You can add it later.</span>
    </div>
    @include('partials.password', ['name' => 'password', 'required' => true, 'minlength' => 8, 'autocomplete' => 'new-password', 'help' => 'At least 8 characters'])
    @if ($errors->any())<p class="error-text" role="alert">{{ $errors->first() }}</p>@endif
    <p class="small muted" style="margin: 0">By creating an account you agree to our <a href="{{ route('terms') }}" style="color: var(--pink-bright)">terms of service</a> and to how we use your data, as set out in our <a href="{{ route('privacy') }}" style="color: var(--pink-bright)">privacy policy</a>.</p>
    <button class="btn btn-primary" type="submit">Create account</button>
    <a class="text-btn" href="{{ route('signin') }}" style="text-align: center">I already have an account</a>
</form>
@endsection
