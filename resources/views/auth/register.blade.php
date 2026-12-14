@extends('frontend.main_master')
@section('main')
<main class="wrap section split">
    <div><span class="kicker">QuickStay Grand Dhaka</span><h1>{{ __('Create your account') }}</h1>
    <p>{{ __('Save rooms, manage your stay and request hotel services.') }}</p></div>
    <form method="post" action="/register" class="panel">@csrf
        <label>{{ __('Guest name') }}<input name="name" required maxlength="100" autocomplete="name" value="{{ old('name') }}"></label>
        <label>{{ __('Email') }}<input type="email" name="email" autocomplete="email" value="{{ old('email') }}" required></label>
        <label>{{ __('Password') }}<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <label>{{ __('Confirm password') }}<input type="password" required name="password_confirmation" autocomplete="new-password"></label>
        <div class="spread"><button class="action">{{ __('Register') }}</button><a href="/login">{{ __('Login') }}</a></div>
    </form>
</main>
@endsection
