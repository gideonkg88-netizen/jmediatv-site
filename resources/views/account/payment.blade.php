@extends('layouts.app', ['tab' => 'account'])
@section('title', 'Payment')
@php
    use App\Support\Format;
    $p = $payment;
    $status = $p['status'] ?? 'pending';
@endphp

@section('content')
<div class="centre" data-payment="{{ $status === 'pending' ? route('payment.status', $p['id']) : '' }}" data-poll="{{ $p['poll_after_s'] ?? 3 }}">
    @if ($status === 'pending')
        <div class="spinner"></div>
        <h1 class="headline-sm">Check your phone</h1>
        <p class="muted" style="margin: 0">Enter your M-Pesa PIN on {{ Format::phone($p['phone'] ?? null) ?? 'your phone' }} to pay {{ $p['currency'] ?? 'KES' }} {{ number_format($p['amount'] ?? 0) }}.</p>
        <p class="small muted" style="margin: 0">This page updates by itself.</p>
        @if (config('jtv.dev_tools'))
            <div class="dev-tools">
                <span class="small muted">Dev: fake M-Pesa server</span>
                <form method="post" action="{{ route('payment.simulate', $p['id']) }}">@csrf
                    <button class="btn btn-secondary" type="submit">Simulate PIN entered</button>
                </form>
                <form method="post" action="{{ route('payment.simulate', $p['id']) }}">@csrf
                    <input type="hidden" name="cancel" value="1">
                    <button class="btn btn-secondary" type="submit">Simulate cancelled</button>
                </form>
            </div>
        @endif
    @elseif ($status === 'succeeded')
        <span class="big-icon ok"><x-icon name="check"/></span>
        <h1 class="headline-sm">You're subscribed</h1>
        <p class="muted" style="margin: 0">
            {{ implode('  ·  ', array_filter([
                !empty($p['receipt']) ? 'M-Pesa receipt ' . $p['receipt'] : null,
                ($u = Format::date($p['paid_until'] ?? null)) ? "Watch until $u" : null,
            ])) }}
        </p>
        <a class="btn btn-primary" href="{{ route('home') }}" style="max-width: 280px">Start watching</a>
    @else
        <span class="big-icon bad"><x-icon name="error"/></span>
        <h1 class="headline-sm">Payment didn't go through</h1>
        <p class="muted" style="margin: 0">{{ $p['message'] ?? 'The payment was not completed.' }}</p>
        <a class="btn btn-primary" href="{{ route('subscribe') }}" style="max-width: 280px">Try again</a>
        <a class="text-btn" href="{{ route('account') }}" style="max-width: 280px">Cancel</a>
    @endif
</div>

@if ($status === 'pending')
    @push('scripts')
        <script>
            (() => {
                const el = document.querySelector('[data-payment]');
                let wait = Math.max(2, Number(el.dataset.poll) || 3);
                const poll = async () => {
                    try {
                        const r = await fetch(el.dataset.payment, { headers: { Accept: 'application/json' } });
                        if (r.ok) {
                            const p = await r.json();
                            if (p.status !== 'pending') return location.reload();
                            if (p.poll_after_s) wait = Math.max(2, p.poll_after_s);
                        }
                    } catch {}
                    setTimeout(poll, wait * 1000);
                };
                setTimeout(poll, wait * 1000);
            })();
        </script>
    @endpush
@endif
@endsection
