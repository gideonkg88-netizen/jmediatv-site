@extends(app(\App\Services\Jammo::class)->signedIn() ? 'layouts.app' : 'layouts.plain')
@section('title', 'Something went wrong')

@section('content')
<div class="error-page">
    <div class="box">
        <span class="big-icon bad"><x-icon name="error"/></span>
        <p class="title-md">{{ $message }}</p>
        <a class="btn btn-primary" href="{{ url()->current() }}" style="max-width: 240px">Try again</a>
        <a class="text-btn" href="{{ route('home') }}">Go home</a>
    </div>
</div>
@endsection
