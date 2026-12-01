@extends('layouts.app', ['tab' => 'account'])
@section('title', 'Profile and password')

@section('content')
@include('partials.bar', ['heading' => 'Profile and password'])
<div class="content narrow">
    <form class="form" method="post" action="{{ route('profile') }}" style="margin: 0; padding: 0 0 24px">
        @csrf
        <div class="field">
            <label for="display_name">Name</label>
            <input id="display_name" name="display_name" value="{{ old('display_name', $account['display_name'] ?? '') }}" required maxlength="80">
        </div>
        <div class="field">
            <label for="phone">M-Pesa number</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone', \App\Support\Format::phone($account['phone'] ?? null)) }}" placeholder="0712 345 678">
        </div>
        @error('profile')<p class="error-text">{{ $message }}</p>@enderror
        @error('display_name')<p class="error-text">{{ $message }}</p>@enderror
        @if (session('profile_saved'))<p class="ok-text">Profile saved</p>@endif
        <button class="btn btn-primary" type="submit">Save</button>
    </form>

    <form class="form" method="post" action="{{ route('password') }}" style="margin: 0; padding: 0">
        @csrf
        @if ($account['has_password'] ?? true)
            <h2 class="title-lg">Change password</h2>
            @include('partials.password', ['name' => 'current_password', 'label' => 'Current password', 'required' => true])
        @else
            <h2 class="title-lg">Add a password</h2>
            <p class="muted" style="margin: 0">You sign in with Google. Add a password to also sign in with your email.</p>
        @endif
        @include('partials.password', ['name' => 'new_password', 'label' => 'New password', 'required' => true, 'minlength' => 8, 'autocomplete' => 'new-password', 'help' => 'At least 8 characters'])
        @error('password')<p class="error-text">{{ $message }}</p>@enderror
        @error('new_password')<p class="error-text">{{ $message }}</p>@enderror
        @if (session('password_saved'))<p class="ok-text">Password changed</p>@endif
        <button class="btn btn-primary" type="submit">{{ ($account['has_password'] ?? true) ? 'Update password' : 'Add a password' }}</button>
    </form>
</div>
@endsection
