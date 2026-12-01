@extends('layouts.doc')
@section('title', 'Delete your account')
@section('description', 'How to delete your JTV account and what happens to your data.')
@php($email = config('jtv.support_email'))

@section('content')
<h1>Delete your JTV account</h1>
<p class="updated">JTV for Android phones, tablets, TVs and the web</p>

@if ($deleted)
    <div class="panel" role="status">
        <p class="title-md" style="margin: 0 0 6px; color: var(--success)">Your account has been deleted.</p>
        <p style="margin: 0">Every device has been signed out. Thanks for watching JTV. You're welcome back any time with a new account.</p>
    </div>
@else
    <p>You can delete your account and the personal data linked to it at any time, in any of these ways.</p>

    <h2>On this page</h2>
    @if ($account)
        <div class="panel warn">
            <p style="margin: 0 0 12px">
                Signed in as <b>{{ $account['email'] }}</b>.
                @if ($account['plan_active'] ?? false)
                    Your plan is active. Any time left on it is lost when you delete your account, and isn't refunded.
                @endif
            </p>
            <form method="post" action="{{ route('delete-account') }}"
                  data-confirm="Delete your JTV account? This can't be undone.">
                @csrf
                @if ($account['has_password'] ?? true)
                    @include('partials.password', ['name' => 'password', 'label' => 'Enter your password to confirm', 'required' => true])
                @endif
                <label class="check">
                    <input type="checkbox" name="confirm" value="1" required>
                    <span>I understand that my account is deleted permanently and can't be recovered.</span>
                </label>
                @error('delete')<p class="error-text" role="alert">{{ $message }}</p>@enderror
                @error('confirm')<p class="error-text" role="alert">{{ $message }}</p>@enderror
                @error('password')<p class="error-text" role="alert">{{ $message }}</p>@enderror
                <button class="btn btn-danger" type="submit">Delete my account</button>
            </form>
        </div>
    @else
        <ol class="steps">
            <li><a href="{{ route('signin', ['next' => 'delete-account']) }}">Sign in to JTV</a> with the account you want to delete.</li>
            <li>You'll come back to this page. If not, open <b>{{ route('delete-account') }}</b>.</li>
            <li>Confirm with your password (not needed if you use Google sign-in), then press <b>Delete my account</b>.</li>
        </ol>
        <p><a class="btn pill primary no-icon" href="{{ route('signin', ['next' => 'delete-account']) }}" style="text-decoration: none">Sign in to delete</a></p>
    @endif

    <h2>In the app</h2>
    <ol class="steps">
        <li>Open JTV on your phone, tablet or TV and go to <b>Account</b>.</li>
        <li>Choose <b>Delete account</b>.</li>
        <li>Confirm, entering your password if you have one.</li>
    </ol>

    <h2>By email</h2>
    <p>
        Can't sign in? Email <a href="mailto:{{ $email }}?subject=Delete%20my%20JTV%20account">{{ $email }}</a> from the
        address on your account, with the subject "Delete my JTV account". Include the M-Pesa number you paid with, if any.
        We'll confirm it's you and delete the account within 7 days.
    </p>
@endif

<h2>What gets deleted</h2>
<ul>
    <li>Your name, email address, phone number and password.</li>
    <li>Your Google sign-in link, if you used Google.</li>
    <li>Your watch history and resume points.</li>
    <li>Every signed-in device. All of them are signed out straight away, and anything playing stops.</li>
</ul>
<p>Deletion happens immediately and can't be undone. You can sign up again later with the same email, but as a new account.</p>

<h2>What we keep, and for how long</h2>
<ul>
    <li><b>Payment records</b> (plan, amount, date, M-Pesa number and receipt): kept for up to 5 years, as Kenyan tax
        and accounting law requires, then deleted.</li>
    <li><b>Anonymous viewing totals</b> (how much each title was watched): kept to pay film makers. They're no longer
        linked to your name, email or phone.</li>
    <li><b>Server logs</b>: deleted within 30 days.</li>
</ul>
<p>Read the full <a href="{{ route('privacy') }}">privacy policy</a>.</p>
@endsection
