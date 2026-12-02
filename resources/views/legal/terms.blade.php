@extends('layouts.doc')
@section('title', 'Terms of service')
@section('description', 'The terms for using JTV: accounts, plans and M-Pesa payments, streaming, and your responsibilities.')
@php
    $company = config('jtv.company');
    $email = config('jtv.support_email');
    $site = parse_url(config('app.url'), PHP_URL_HOST) ?: 'jmediatv.co.ke';
@endphp

@section('content')
<h1>Terms of service</h1>
<p class="updated">Last updated {{ \Carbon\Carbon::parse(config('jtv.terms_updated'))->format('j F Y') }}</p>

<p>
    These terms are an agreement between you and {{ $company }} ("we", "us"). They cover the JTV apps for
    Android phones, tablets and TVs and the website at {{ $site }}. By creating an account or watching on JTV, you
    agree to them. If you don't agree, please don't use JTV.
</p>

<h2>1. Your account</h2>
<ul>
    <li>You must be 18 or older to create an account. Parents and guardians are responsible for what children watch
        on their account. Each title shows an age rating to help.</li>
    <li>Give accurate details and keep your password private. You're responsible for everything done with your
        account, including on devices you've signed in to.</li>
    <li>You can see the devices signed in to your account, and sign them out, under <b>Account → My devices</b>.</li>
    <li>One account is for one household. Don't sell, share for money, or transfer your account.</li>
</ul>

<h2>2. Plans and payment</h2>
<ul>
    <li>Watching needs an active plan. We offer plans of different lengths, for example weekly or monthly. Each
        plan's price and length are shown in the app and on the website before you pay, in Kenya shillings,
        including any taxes we're required to charge.</li>
    <li>You pay with <b>M-Pesa</b>. We send a payment request to the number you choose, and your plan starts as soon
        as M-Pesa confirms the payment.</li>
    <li><b>Plans don't renew automatically.</b> When your time runs out, watching stops until you pay again. We never
        take money from your M-Pesa without you entering your PIN.</li>
    <li>Paying before your plan ends doesn't lose any days: the new period is added to the time you have left.</li>
    <li>Each plan allows <b>one screen at a time</b>. If you start watching on another device, playback stops on
        the first one.</li>
    <li>Payments aren't refundable, and unused time isn't refunded if you stop using JTV or delete your account. This
        doesn't affect your rights under Kenyan consumer law. If you were charged in error, for example twice for the
        same plan, email us with the M-Pesa receipt number and we'll put it right.</li>
    <li>We may change prices or plans. A change never affects time you've already paid for, and we'll show the new
        price before you pay again.</li>
</ul>

<h2>3. Watching</h2>
<ul>
    <li>Films and series on JTV are licensed to you for personal, non-commercial viewing, in streaming form only,
        while your plan is active. You don't own them.</li>
    <li>You may not download, record, copy, re-stream, publicly show, or share films or series from JTV, or try to
        get around the protections on the streams.</li>
    <li>The catalogue changes. Titles are added and may be removed when our rights to them end.</li>
    <li>Video quality depends on your internet connection and device. Streaming uses mobile data, which your network
        may charge for.</li>
</ul>

<h2>4. Using JTV fairly</h2>
<p>You agree not to:</p>
<ul>
    <li>use JTV for anything unlawful, or in a way that harms JTV, the film makers on it, or other viewers;</li>
    <li>try to access accounts, systems or content you aren't allowed to, or test, scan or overload our systems;</li>
    <li>use bots, scrapers or other automated tools on JTV;</li>
    <li>copy, change, reverse-engineer or resell the apps, the website or the service.</li>
</ul>

<h2>5. Content and ownership</h2>
<p>
    The films and series belong to their film makers and rights holders, who license them to JTV. The JTV name, logo,
    apps and website belong to {{ $company }}. Nothing in these terms gives you any rights to them beyond watching
    as described here.
</p>

<h2>6. Ending your account</h2>
<ul>
    <li>You can stop using JTV at any time, and you can delete your account in the app under <b>Account</b> or on the
        <a href="{{ route('delete-account') }}">delete your account</a> page.</li>
    <li>We may suspend or close an account that breaks these terms, for example by sharing content or misusing
        payments. We'll tell you why unless the law or security stops us. If we close an account by mistake or
        without good reason, we'll refund the unused time.</li>
</ul>

<h2>7. The service</h2>
<p>
    We work to keep JTV available and running smoothly, but we can't promise it will always be uninterrupted or
    error-free. We may pause it for maintenance, and we may change, add or remove features.
</p>

<h2>8. Liability</h2>
<p>
    JTV is provided "as is". To the extent the law allows, we aren't liable for indirect or consequential losses.
    Our total liability to you for any claim is limited to what you paid us in the three months before it. Nothing
    in these terms limits liability that can't be limited under Kenyan law.
</p>

<h2>9. Privacy</h2>
<p>
    How we collect and use your personal data is explained in our <a href="{{ route('privacy') }}">privacy policy</a>.
</p>

<h2>10. Changes to these terms</h2>
<p>
    We may update these terms. If we do, we'll change the date at the top, and for significant changes we'll tell
    you in the app or by email before they apply. If you keep using JTV after a change, the new terms apply. If you
    don't agree with them, you can stop using JTV and delete your account.
</p>

<h2>11. Law and disputes</h2>
<p>
    These terms are governed by the laws of Kenya. If you have a problem, please contact us first and we'll try to
    resolve it. If we can't, either of us may take it to the courts of Kenya.
</p>

<h2>12. Contact</h2>
<p>{{ $company }}, Nairobi, Kenya · <a href="mailto:{{ $email }}">{{ $email }}</a></p>
@endsection
