@extends('layouts.app', ['tab' => 'account'])
@section('title', 'Payment history')
@php use App\Support\Format; @endphp

@section('content')
@include('partials.bar', ['heading' => 'Payment history'])
<div class="content narrow list">
    @forelse ($payments as $p)
        <div class="card payment">
            <div>
                <b class="title-md">{{ $p['plan_name'] ?? $p['plan_code'] ?? 'Plan' }}</b>
                <div class="small muted">{{ Format::dateTime($p['created_at'] ?? null) }}</div>
                @if (!empty($p['receipt']))<div class="small muted">M-Pesa receipt {{ $p['receipt'] }}</div>@endif
                @if (($p['status'] ?? '') === 'failed' && !empty($p['message']))<div class="small" style="color: var(--error)">{{ $p['message'] }}</div>@endif
                @if (($p['status'] ?? '') === 'succeeded' && ($u = Format::date($p['paid_until'] ?? null)))<div class="small muted">Watch until {{ $u }}</div>@endif
            </div>
            <div style="text-align: right">
                <b class="title-md">{{ $p['currency'] ?? 'KES' }} {{ number_format($p['amount'] ?? 0) }}</b>
                <div class="status {{ $p['status'] ?? '' }}">{{ $p['status'] ?? '' }}</div>
            </div>
        </div>
    @empty
        <p class="empty" style="padding-top: 40px">No payments yet.</p>
    @endforelse
</div>
@endsection
