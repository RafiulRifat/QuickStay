@extends('frontend.main_master')
@section('main')
<main class="wrap section split">
    <div><span class="kicker">QuickStay Grand Dhaka</span><h1>{{ __('Welcome back') }}</h1>
        <img class="photo" src="/frontend/assets/img/room/room-style-img4.jpg" alt="">
    </div>
    <form method="post" class="panel" action="/login">@csrf
        <label>{{ __('Email, name or phone') }}<input required type="text" name="login" value="{{ old('login') }}" autocomplete="username"></label>
        <label>{{ __('Password') }}<input required type="password" name="password" autocomplete="current-password"></label>
        <label><input type="checkbox" name="remember"> {{ __('Remember me') }}</label>
        <button class="action">{{ __('Login') }}</button>
        <p class="mt-4"><a href="/register">{{ __('Register') }}</a></p>
        @if(config('mail.default')!=='array')<a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>@endif
    </form>
</main>
@endsection
