@extends('layouts.app', ['tab' => 'account'])
@section('title', 'Choose a plan')
@php use App\Support\Format; @endphp

@section('content')
@include('partials.bar', ['heading' => $sub['active'] ? 'Extend my plan' : 'Choose a plan', 'back' => url()->previous() !== url()->current() ? url()->previous() : route('account')])
<div class="content narrow">
    @if (!$plans)
        <p class="empty">No plans are available right now.</p>
    @else
        <form class="form" method="post" action="{{ route('subscribe') }}" style="margin: 0; padding: 0">
            @csrf
            @if ($sub['active'])
                <p class="muted" style="margin: 0">Paying early never loses days: each payment adds to the time you have left.</p>
            @endif
            @foreach ($plans as $i => $plan)
                <label class="plan">
                    <input type="radio" name="plan_code" value="{{ $plan['code'] }}" @checked(old('plan_code', $plans[0]['code']) === $plan['code'])>
                    <span>
                        <b class="title-md">{{ $plan['name'] }}</b>
                        <span class="small muted" style="display: block">{{ $plan['period_days'] }} days · {{ $plan['max_streams'] }} screen{{ $plan['max_streams'] === 1 ? '' : 's' }} at a time</span>
                    </span>
                    <span class="price">{{ $plan['currency'] }} {{ number_format($plan['price']) }}</span>
                </label>
            @endforeach
            <div class="field">
                <label for="phone">M-Pesa number</label>
                <input id="phone" name="phone" type="tel" required placeholder="0712 345 678"
                       value="{{ old('phone', Format::phone($sub['phone'] ?? null) ?? Format::phone($account['phone'] ?? null)) }}">
                <span class="help">You'll get a prompt on this phone to enter your M-Pesa PIN.</span>
            </div>
            @if ($errors->any())<p class="error-text" role="alert">{{ $errors->first() }}</p>@endif
            <button class="btn btn-primary" type="submit">Pay with M-Pesa</button>
        </form>
    @endif
</div>
@endsection
