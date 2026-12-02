@extends('layouts.doc')
@section('title', 'Privacy policy')
@section('description', 'How JTV collects, uses and protects your personal data.')
@php
    $company = config('jtv.company');
    $email = config('jtv.support_email');
@endphp

@section('content')
<h1>Privacy policy</h1>
<p class="updated">Last updated {{ \Carbon\Carbon::parse(config('jtv.policy_updated'))->format('j F Y') }}</p>

<p>
    This policy explains what personal data {{ $company }} ("we", "us") collects when you use the JTV
    apps for Android phones, tablets and TVs and the website at {{ parse_url(config('app.url'), PHP_URL_HOST) ?: 'jmediatv.co.ke' }},
    why we collect it, who we share it with, and the choices you have. We follow the Kenya Data Protection Act, 2019. Using JTV is also covered by our <a href="{{ route('terms') }}">terms of service</a>.
</p>

<h2>What we collect</h2>
<ul>
    <li><b>Your account:</b> your name, email address, and a password, which we store only in hashed form. If you sign in
        with Google, we get your name, email address and Google account ID from Google. We never see your Google password.</li>
    <li><b>Your M-Pesa number and payments:</b> the phone number you pay from, the plan, the amount, the date, and the
        M-Pesa receipt number Safaricom returns. We never see your M-Pesa PIN.</li>
    <li><b>Your devices:</b> a random ID that the app or browser creates for your device, a device name (for example
        "Pixel 8" or "Web · Chrome on Windows"), and when each device signed in and was last active.</li>
    <li><b>What you watch:</b> which videos you play, how far you got, and how long you watched. We use this so you can
        resume where you left off and so that only one screen plays at a time.</li>
    <li><b>Technical logs:</b> our servers keep standard request logs, including IP addresses, for a short time to keep
        the service running and secure.</li>
</ul>
<p>We don't use advertising, ad tracking or third-party analytics in the apps or on the website.</p>

<h2>How we use it</h2>
<ul>
    <li>To create and run your account, sign you in and keep you signed in on your devices.</li>
    <li>To take payments with M-Pesa and to show your plan and payment history.</li>
    <li>To stream films and series, remember where you stopped, and allow one screen at a time.</li>
    <li>To show you the devices signed in to your account and let you sign them out.</li>
    <li>To pay the film makers whose work you watch. We pay them from <b>total, anonymous</b> watch time per title.
        Creators never see who watched.</li>
    <li>To prevent fraud and abuse, keep the service secure, and meet our legal and tax obligations.</li>
    <li>To answer you when you contact us.</li>
</ul>

<h2>Who we share it with</h2>
<p>We don't sell your personal data. We share only what's needed with:</p>
<ul>
    <li><b>Safaricom (M-Pesa)</b>, to send the payment request to your phone and confirm payment.</li>
    <li><b>Google</b>, only if you choose "Continue with Google", to confirm who you are.</li>
    <li><b>Our hosting and network providers</b>, including Cloudflare, who run the servers and network JTV uses
        and process data only on our instructions.</li>
    <li><b>Authorities</b>, where the law requires it.</li>
</ul>

<h2>How long we keep it</h2>
<ul>
    <li>Account, device and viewing data: while your account is open. When you delete your account, we delete it
        straight away, as described below.</li>
    <li>Payment records: for as long as Kenyan tax and accounting law requires, currently up to 5 years after the payment.</li>
    <li>Server logs: up to 30 days.</li>
</ul>

<h2>Deleting your account</h2>
<p>
    You can delete your account at any time, in the app under <b>Account</b> or on the
    <a href="{{ route('delete-account') }}">delete your account</a> page. Deleting:
</p>
<ul>
    <li>removes your name, email address, phone number, password, Google link and resume points;</li>
    <li>signs out every device and stops anything playing.</li>
</ul>
<p>
    We keep your payment records (amount, date, M-Pesa number and receipt) for the legal period above. We also keep
    anonymous viewing totals, which can no longer be linked to you. Any time left on your plan is lost and isn't refunded.
</p>

<h2>Security</h2>
<p>
    All traffic to JTV uses HTTPS. Passwords are hashed, never stored as written. Sign-ins use short-lived tokens. The
    apps store them encrypted with the Android Keystore; the website keeps them on our server, never in your browser.
    Video links are signed and expire.
</p>

<h2>Children</h2>
<p>
    JTV accounts are for adults. Each title shows an age rating, and parents and guardians are responsible for what
    children watch on their account. We don't knowingly collect data from children under 13. If you think a child has
    given us personal data, contact us and we'll delete it.
</p>

<h2>Your rights</h2>
<p>
    Under the Data Protection Act you can ask to see the personal data we hold about you, correct it, delete it, object
    to how we use it, or receive a copy of it. You can change your name and phone number yourself under
    <b>Account → Profile and password</b>. For anything else, email <a href="mailto:{{ $email }}">{{ $email }}</a>. You can
    also complain to the Office of the Data Protection Commissioner (<a href="https://www.odpc.go.ke" rel="noopener">odpc.go.ke</a>).
</p>

<h2>Changes to this policy</h2>
<p>If we change this policy, we'll update the date at the top. If a change is significant, we'll also tell you in the app or by email.</p>

<h2>Contact</h2>
<p>{{ $company }}, Nairobi, Kenya · <a href="mailto:{{ $email }}">{{ $email }}</a></p>
@endsection
